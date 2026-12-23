<?php
namespace App\Http\Controllers\Platform;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Platform\PlatformAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlatformTenantDomainController extends Controller
{
    public function index(int $tenantId)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        $domains=$tenant->domains()->orderByDesc('is_primary')->orderBy('domain')->get();
        $primaryLandingDomain = $domains->first(fn ($domain) => $domain->is_primary && $domain->isVerified());
        $reassignableDomains=TenantDomain::where('status',TenantDomain::STATUS_DISABLED)->where('tenant_id','!=',$tenant->id)->orderBy('domain')->get();
        return view('platform.tenants.domains',compact('tenant','domains','primaryLandingDomain','reassignableDomains'));
    }
    public function storeCustom(Request $request,int $tenantId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        abort_if($tenant->trashed(),422,'Archived restaurants cannot receive domains.');
        $data=$request->validate(['domain'=>['required','string','max:253','regex:/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/i']]);
        $domain=strtolower(rtrim(trim($data['domain']),'.'));
        $this->assertNotPlatformDomain($domain);
        abort_unless(app(SubscriptionEntitlementService::class)->allows($tenant,'custom_domain'),422,'The current subscription does not include custom domains.');
        $this->assertAvailable($domain);
        $token=Str::random(48);
        $record=TenantDomain::create(['tenant_id'=>$tenant->id,'domain'=>$domain,'domain_type'=>TenantDomain::TYPE_CUSTOM,'status'=>TenantDomain::STATUS_PENDING,'verification_token_hash'=>hash('sha256',$token)]);
        $audit->record('tenant.domain.verification_started',$record,['domain'=>$domain],$tenant->id);
        return back()->with('status','Domain added. Publish the DNS TXT record, then verify it.')->with('domain_verification',['domain_id'=>$record->id,'domain'=>$domain,'token'=>$token]);
    }
    public function storeSubdomain(int $tenantId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        abort_if($tenant->trashed(),422,'Archived restaurants cannot receive domains.');
        $root=strtolower(trim((string)config('tenancy.root_domain')));
        abort_if($root==='',422,'TENANT_ROOT_DOMAIN must be configured.');
        $domain=$tenant->slug.'.'.$root;
        $this->assertAvailable($domain);
        $record=TenantDomain::create(['tenant_id'=>$tenant->id,'domain'=>$domain,'domain_type'=>TenantDomain::TYPE_PLATFORM_SUBDOMAIN,'is_primary'=>!$tenant->domains()->where('is_primary',true)->exists(),'status'=>TenantDomain::STATUS_VERIFIED,'verified_at'=>now()]);
        $audit->record('tenant.domain.subdomain.provisioned',$record,['domain'=>$domain],$tenant->id);
        return back()->with('status','Platform subdomain provisioned. Wildcard DNS and TLS must be configured at the ingress.');
    }
    public function verify(int $tenantId,int $domainId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        $domain=TenantDomain::where('tenant_id',$tenant->id)->findOrFail($domainId);
        abort_if($domain->domain_type!==TenantDomain::TYPE_CUSTOM,422,'Platform subdomains are verified automatically.');
        abort_if($domain->status===TenantDomain::STATUS_DISABLED,409,'Disabled domains must be reassigned first.');
        $records=@dns_get_record('_cloudbistro-verification.'.$domain->domain,DNS_TXT);
        $verified=false;
        foreach(is_array($records)?$records:[] as $record){
            $value = trim((string) ($record['txt'] ?? $record['entries'][0] ?? ''));
            $value = trim($value, "\"'");
            if(str_starts_with($value,'cloudbistro-verification=') && $domain->verification_token_hash && hash_equals($domain->verification_token_hash,hash('sha256',substr($value,25)))){$verified=true;break;}
        }
        if($verified){
            $domain->forceFill([
                'status' => TenantDomain::STATUS_VERIFIED,
                'verified_at' => now(),
                'is_primary' => !$tenant->domains()->where('is_primary', true)->exists(),
            ])->save();
            $audit->record('tenant.domain.verified',$domain,['domain'=>$domain->domain],$tenant->id);
            return back()->with('status','Domain ownership verified.');
        }
        $domain->forceFill(['status'=>TenantDomain::STATUS_FAILED])->save();
        $audit->record('tenant.domain.verification_failed',$domain,['domain'=>$domain->domain],$tenant->id);
        return back()->withErrors(['domain'=>'DNS TXT proof was not found or did not match. Wait for DNS propagation and retry.']);
    }
    public function makePrimary(int $tenantId,int $domainId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        $domain=TenantDomain::where('tenant_id',$tenant->id)->where('status',TenantDomain::STATUS_VERIFIED)->findOrFail($domainId);
        DB::transaction(function () use ($tenant, $domain): void {
            Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            TenantDomain::where('tenant_id', $tenant->id)->update(['is_primary' => false]);
            $domain->forceFill(['is_primary' => true])->save();
        });
        $audit->record('tenant.domain.primary_changed',$domain,['domain'=>$domain->domain],$tenant->id);
        return back()->with('status','Primary storefront domain updated.');
    }
    public function disable(int $tenantId,int $domainId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        $domain=TenantDomain::where('tenant_id',$tenant->id)->findOrFail($domainId);
        DB::transaction(function () use ($tenant, $domain): void {
            Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            $wasPrimary = $domain->is_primary;
            $domain->forceFill(['status' => TenantDomain::STATUS_DISABLED, 'is_primary' => false])->save();
            if ($wasPrimary) {
                $replacement = TenantDomain::where('tenant_id', $tenant->id)
                    ->where('status', TenantDomain::STATUS_VERIFIED)
                    ->orderBy('id')->first();
                if ($replacement) {
                    $replacement->forceFill(['is_primary' => true])->save();
                }
            }
        });
        $audit->record('tenant.domain.disabled',$domain,['domain'=>$domain->domain],$tenant->id);
        return back()->with('status','Domain disabled; its unique reservation remains protected.');
    }
    public function reassign(int $tenantId,int $domainId,PlatformAudit $audit)
    {
        $tenant=Tenant::withTrashed()->findOrFail($tenantId);
        abort_if($tenant->trashed(),422,'Archived restaurants cannot receive domains.');
        $domain=TenantDomain::where('status',TenantDomain::STATUS_DISABLED)->where('tenant_id','!=',$tenant->id)->findOrFail($domainId);
        $token=Str::random(48);$oldTenantId=$domain->tenant_id;
        $domain->forceFill(['tenant_id'=>$tenant->id,'domain_type'=>TenantDomain::TYPE_CUSTOM,'status'=>TenantDomain::STATUS_PENDING,'is_primary'=>false,'verified_at'=>null,'verification_token_hash'=>hash('sha256',$token)])->save();
        $audit->record('tenant.domain.reassigned',$domain,['previous_tenant_id'=>$oldTenantId,'requires_new_dns_verification'=>true],$tenant->id);
        return back()->with('status','Domain reassigned. It remains unavailable until fresh DNS verification.')->with('domain_verification',['domain_id'=>$domain->id,'domain'=>$domain->domain,'token'=>$token]);
    }
    private function assertAvailable(string $domain):void
    {
        if(TenantDomain::where('domain_hash',hash('sha256',$domain))->exists())throw ValidationException::withMessages(['domain'=>'This domain is already reserved. Use the controlled reassignment flow.']);
    }
    private function assertNotPlatformDomain(string $domain):void
    {
        $hosts=array_filter([config('tenancy.root_domain'),parse_url((string)config('app.url'),PHP_URL_HOST),...config('tenancy.platform_hosts',[])]);
        foreach($hosts as $host){$host=strtolower(trim((string)$host));if($host!==''&&($domain===$host||str_ends_with($domain,'.'.$host)))throw ValidationException::withMessages(['domain'=>'Platform-owned hostnames cannot be registered as custom domains.']);}
    }
}