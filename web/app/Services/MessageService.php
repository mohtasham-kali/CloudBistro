<?php

namespace App\Services;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use Exception;
use App\Enums\Ask;
use App\Models\User;
use App\Models\Message;
use App\Models\Branch;
use Illuminate\Support\Arr;
use App\Models\MessageHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\MessageRequest;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;

class MessageService
{
    public $message;

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'asc';
            return Message::with('messageHistory','user', 'user.media')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(
                ['branch_id' => $request->branch_id, 'user_id' => $request->user_id]
            )->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(MessageRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $tenantId = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id;
                if ((int) $request->branch_id > 0) {
                    Branch::where('tenant_id', $tenantId)->findOrFail($request->branch_id);
                }
                User::where('tenant_id', $tenantId)->findOrFail($request->user_id);
                if ($request->receiver_id) {
                    User::where('tenant_id', $tenantId)->findOrFail($request->receiver_id);
                }
                if ($request->message_id) {
                    $this->message  = Message::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->message_id);
                    $messageHistory = MessageHistory::create(
                        Arr::except($request->validated(), ['branch_id']) + ['message_id' => $request->message_id]
                    );
                } else {
                    $this->message  = Message::create(
                        ['tenant_id' => app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id] + 
                        Arr::except(
                            $request->validated(),
                            ['user_id', 'text', 'is_read']
                        ) + ['user_id' => $request->receiver_id]
                    );
                    $messageHistory = MessageHistory::create(
                        Arr::except($request->validated(), ['branch_id']) + ['message_id' => $this->message->id]
                    );
                }
                if ($request->image) {
                    $messageHistory->addMediaFromRequest('image')->toMediaCollection('message');
                }
            });
            return $this->message;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function destroy(Message $message)
    {
        $this->assertTenantMessage($message);
        try {
            DB::transaction(function () use ($message) {
                MessageHistory::where('tenant_id', $message->tenant_id)->where('message_id', $message->id)->delete();
                $message->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Message $message): Message
    {
        $this->assertTenantMessage($message);
        if (isset($customer) && (int) $customer->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
            throw new ModelNotFoundException();
        }
        try {
            return $message;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function changeStatus(Message $message, User $customer)
    {
        $this->assertTenantMessage($message);
        if ((int) $customer->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
            throw new ModelNotFoundException();
        }
        try {
            MessageHistory::where(['tenant_id' => $message->tenant_id, 'message_id' => $message->id, 'user_id' => $customer->id, 'is_read' => Ask::NO])->update(['is_read' => Ask::YES]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
    private function assertTenantMessage(Message $message): void
    {
        if ((int) $message->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
            throw new ModelNotFoundException();
        }
    }

}
