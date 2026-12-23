<template>
    <LoadingComponent :props="loading" />
    <div class="db-card db-tab-div active">
        <div class="db-card-header"><h3 class="db-card-title">Subscription & Billing</h3></div>
        <div class="db-card-body">
            <div v-if="current" class="mb-5 rounded-lg border p-4">
                <h4 class="text-base font-semibold">Current / latest subscription</h4>
                <p class="mt-2">{{ current.package_name_snapshot || current.package?.name || 'Plan' }} · <strong class="capitalize">{{ current.status }}</strong></p>
                <p class="text-sm text-gray-500" v-if="current.starts_at">Starts {{ formatDate(current.starts_at) }} · Ends {{ current.ends_at ? formatDate(current.ends_at) : 'No expiry' }}</p>
                <div v-for="payment in current.payments || []" :key="payment.id" class="mt-2 text-sm">
                    Payment {{ payment.currency }} {{ payment.amount }} · {{ payment.payment_channel }} · {{ payment.status }}
                    <span v-if="payment.rejection_reason" class="text-red-600"> — {{ payment.rejection_reason }}</span>
                </div>
            </div>
            <div v-if="latestRequest" class="mb-5 rounded-lg border border-amber-200 p-4">
                <h4 class="font-semibold">Latest payment request: <span class="capitalize">{{ latestRequest.status }}</span></h4>
                <p v-for="payment in latestRequest.payments || []" :key="payment.id" class="mt-1 text-sm">{{ payment.payment_channel }} · {{ payment.transaction_reference }} · {{ payment.status }} <span v-if="payment.rejection_reason" class="text-red-600">— {{ payment.rejection_reason }}</span></p>
            </div>
            <h4 class="text-base font-semibold mb-2">Current feature access</h4>
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2 mb-6">
                <div v-for="(feature, key) in entitlements" :key="key" class="rounded border p-3 text-sm">
                    <strong>{{ key.replaceAll('_', ' ') }}</strong><span class="ml-2" :class="feature.enabled ? 'text-green-600' : 'text-red-600'">{{ feature.enabled ? 'Included' : 'Not included' }}</span><p v-if="!feature.enabled" class="mt-1 text-xs text-gray-500">This feature is disabled by your current plan. Choose a plan below that includes it and request an upgrade.</p>
                </div>
                <p v-if="!Object.keys(entitlements).length" class="text-sm text-amber-700">No active plan is currently granting feature access. Select an available plan below and submit payment proof; features remain unavailable until a Super Admin approves the subscription.</p>
            </div>
            <h4 class="text-base font-semibold mb-3">Available plans</h4>
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3 mb-6">
                <button v-for="plan in packages" :key="plan.id" type="button" @click="selectedPackage = plan.id"
                    class="rounded-lg border p-4 text-left transition"
                    :class="selectedPackage === plan.id ? 'border-primary bg-primary/5' : 'border-gray-200 bg-white'">
                    <strong class="block">{{ plan.name }}</strong>
                    <span class="text-sm">{{ plan.currency }} {{ plan.price }} / {{ plan.billing_period }}</span>
                    <span class="mt-2 block text-xs text-gray-500">{{ plan.description }}</span>
                    <span class="mt-2 block text-xs" v-for="feature in plan.features" :key="feature.feature_key">
                        {{ feature.label }}: {{ feature.is_enabled ? 'Included' : 'Not included' }}
                    </span>
                </button>
            </div>
            <section v-if="paymentDetails && Object.values(paymentDetails).some(value => !!value)" class="rounded-lg border border-primary/20 bg-primary/5 p-4 mb-5">
                <h4 class="text-base font-semibold mb-2">Cloud Bistro payment details</h4>
                <dl class="grid sm:grid-cols-2 gap-3 text-sm">
                    <div v-if="paymentDetails.payment_bank_name"><dt class="text-gray-500">Bank</dt><dd class="font-semibold">{{ paymentDetails.payment_bank_name }}</dd></div>
                    <div v-if="paymentDetails.payment_account_title"><dt class="text-gray-500">Account title</dt><dd class="font-semibold">{{ paymentDetails.payment_account_title }}</dd></div>
                    <div v-if="paymentDetails.payment_account_number"><dt class="text-gray-500">Account number</dt><dd class="font-semibold">{{ paymentDetails.payment_account_number }}</dd></div>
                    <div v-if="paymentDetails.payment_iban"><dt class="text-gray-500">IBAN</dt><dd class="font-semibold">{{ paymentDetails.payment_iban }}</dd></div>
                    <div v-if="paymentDetails.payment_easypaisa_number"><dt class="text-gray-500">Easypaisa</dt><dd class="font-semibold">{{ paymentDetails.payment_easypaisa_number }}</dd></div>
                </dl>
                <p v-if="paymentDetails.payment_instructions" class="mt-3 text-sm whitespace-pre-line">{{ paymentDetails.payment_instructions }}</p>
            </section>
            <section class="rounded-lg border p-4">
                <h4 class="text-base font-semibold mb-3">Submit payment proof</h4>
                <p v-if="!billingEnabled" class="text-sm text-amber-700">Manual subscription payments are temporarily disabled by the platform.</p>
                <form v-else @submit.prevent="submitProof">
                <div class="form-row">
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Payment channel</label>
                        <select v-model="form.payment_channel" class="db-field-control">
                            <option value="easypaisa">Easypaisa</option>
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Transaction reference</label>
                        <input v-model="form.transaction_reference" class="db-field-control" required maxlength="120">
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Payment date</label>
                        <input v-model="form.paid_at" type="date" class="db-field-control" required>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Receipt / screenshot (JPG, PNG or PDF, max 5 MB)</label>
                        <input ref="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" class="db-field-control" required>
                    </div>
                    <div class="form-col-12">
                        <button type="submit" class="db-btn text-white bg-primary" :disabled="submitting || !selectedPackage">
                            <i class="lab lab-save"></i><span>{{ submitting ? 'Submitting…' : 'Submit for review' }}</span>
                        </button>
                        <p class="mt-2 text-xs text-gray-500">Your plan activates only after Cloud Bistro verifies the transaction and approves the receipt.</p>
                    </div>
                </div>
                </form>
            </section>
            <h4 class="text-base font-semibold mt-6 mb-3">Subscription history</h4>
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr><th class="p-2 text-left">Plan</th><th class="p-2 text-left">Status</th><th class="p-2 text-left">Period</th></tr></thead>
                <tbody><tr v-for="entry in history" :key="entry.id" class="border-t">
                    <td class="p-2">{{ entry.package_name_snapshot || entry.package?.name }}</td><td class="p-2 capitalize">{{ entry.status }}</td>
                    <td class="p-2">{{ entry.starts_at ? formatDate(entry.starts_at) : 'Pending' }} – {{ entry.ends_at ? formatDate(entry.ends_at) : '—' }}</td>
                </tr><tr v-if="!history.length"><td colspan="3" class="p-2 text-gray-500">No subscription history yet.</td></tr></tbody>
            </table></div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import LoadingComponent from '../../components/LoadingComponent';
import alertService from '../../../../services/alertService';

export default {
    name: 'SubscriptionComponent',
    components: { LoadingComponent },
    data() {
        return {
            loading: { isActive: false },
            submitting: false,
            current: null,
            latestRequest: null,
            packages: [],
            history: [],
            entitlements: {},
            billingEnabled: false,
            paymentDetails: {},
            selectedPackage: null,
            form: { payment_channel: 'easypaisa', transaction_reference: '', paid_at: new Date().toISOString().slice(0, 10) },
        };
    },
    mounted() { this.load(); },
    methods: {
        formatDate(value) { return new Date(value).toLocaleDateString(); },
        async load() {
            this.loading.isActive = true;
            try {
                const response = await axios.get('admin/subscription');
                this.current = response.data.current_subscription;
                this.latestRequest = response.data.latest_request;
                this.packages = response.data.available_packages || [];
                this.history = response.data.history?.data || [];
                this.entitlements = response.data.entitlements || {};
                this.billingEnabled = response.data.billing_enabled === true;
                this.paymentDetails = response.data.payment_details || {};
                this.selectedPackage = this.packages[0]?.id || null;
            } catch (error) {
                alertService.error(error);
            } finally {
                this.loading.isActive = false;
            }
        },
        async submitProof() {
            if (!this.selectedPackage || !this.$refs.proof?.files?.length) return;
            this.submitting = true;
            const payload = new FormData();
            payload.append('package_id', this.selectedPackage);
            payload.append('payment_channel', this.form.payment_channel);
            payload.append('transaction_reference', this.form.transaction_reference);
            payload.append('paid_at', this.form.paid_at);
            payload.append('proof', this.$refs.proof.files[0]);
            try {
                const response = await axios.post('admin/subscription/payment-proof', payload, { headers: { 'Content-Type': 'multipart/form-data' } });
                alertService.success(response.data.message);
                this.form.transaction_reference = '';
                this.$refs.proof.value = '';
                await this.load();
            } catch (error) {
                alertService.error(error);
            } finally {
                this.submitting = false;
            }
        },
    },
};
</script>