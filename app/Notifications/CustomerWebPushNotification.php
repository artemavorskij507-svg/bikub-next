<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;use Illuminate\Contracts\Queue\ShouldQueue;use Illuminate\Notifications\Notification;use NotificationChannels\WebPush\WebPushChannel;use NotificationChannels\WebPush\WebPushMessage;
class CustomerWebPushNotification extends Notification implements ShouldQueue,ProvidesDeliveryLogContext{use Queueable;public function __construct(private string $title,private string $body,private string $url='/account/notifications'){}public function via(object $notifiable):array{$pushEnabled=rescue(fn()=>app(\App\Settings\OperationsSettings::class)->push_notifications_enabled,true,report:false)??true;return($pushEnabled&&($notifiable->communication_preferences['push']??false)&&$notifiable->pushSubscriptions()->exists())?[WebPushChannel::class]:[];}public function toWebPush(object $notifiable):WebPushMessage{return(new WebPushMessage)->title($this->title)->body($this->body)->data(['url'=>$this->safeUrl()])->action('Open','open');}private function safeUrl():string{return str_starts_with($this->url,'/account')&&!str_starts_with($this->url,'//')?$this->url:'/account/notifications';}
    public function deliveryLogContext():array{return['event_key'=>'web_push','order_id'=>null,'action_url'=>$this->safeUrl(),'payload'=>['title'=>$this->title,'body'=>$this->body,'url'=>$this->url]];}
    public function failed(\Throwable $exception):void{
        if($uuid=$this->id??null){
            \App\Models\NotificationDeliveryLog::where('notification_uuid',$uuid)->where('status','queued')->update(['status'=>'failed','provider_error'=>$exception->getMessage()]);
        }
    }
}
