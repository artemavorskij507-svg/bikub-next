<?php
namespace Tests\Feature\Account;
use Tests\TestCase;
final class CustomerRewardsBillingContractTest extends TestCase
{
 public function test_rewards_and_billing_surfaces_are_localized_and_no_fake():void
 {
  $files=array_merge(glob(resource_path('views/account/rewards/*.blade.php')),[resource_path('views/account/billing/show.blade.php')]);
  foreach($files as $file){$view=file_get_contents($file);$this->assertStringContainsString('account_rewards_ui.',$view,$file);$this->assertStringNotContainsString('Vipps',$view,$file);$this->assertStringNotContainsString('wallet',$view,$file);}
  foreach(['ru','nb','en','uk'] as $locale){$dict=require lang_path($locale.'/account_rewards_ui.php');$this->assertArrayHasKey('paused_title',$dict);$this->assertArrayHasKey('payment_truth',$dict);}
  $this->assertFalse((bool)config('reward_benefits.activation_enabled'));$this->assertFalse((bool)config('rewards.auto_triggers_enabled'));$this->assertFalse((bool)config('rewards.referral_points_enabled'));$this->assertFalse((bool)config('rewards.order_points_enabled'));$this->assertFalse((bool)config('rewards.coupon_points_enabled'));$this->assertFalse((bool)config('rewards.wallet_enabled'));
 }
}
