<?php
namespace Tests\Feature\Account;
use Tests\TestCase;
final class CustomerOrdersLocalizationContractTest extends TestCase
{
 public function test_orders_customer_views_have_no_hardcoded_cyrillic_or_raw_status_fallbacks():void
 {
  $files=[resource_path('views/account/orders/index.blade.php'),resource_path('views/account/orders/show.blade.php'),resource_path('views/account/orders/partials/order-command-panel.blade.php')];
  foreach($files as $file){$view=file_get_contents($file);$this->assertDoesNotMatchRegularExpression('/[А-Яа-яЁёІіЇїЄє]/u',$view,$file);$this->assertStringNotContainsString("->replace('_',' ')->title()",$view,$file);}
  $base=require lang_path('en/account_orders_ui.php');
  foreach(['ru','nb','en','uk'] as $locale){$dict=require lang_path($locale.'/account_orders_ui.php');$this->assertSame(array_keys($base),array_keys($dict),$locale);$this->assertSame(array_keys($base['statuses']),array_keys($dict['statuses']),$locale);$this->assertSame(array_keys($base['payment']),array_keys($dict['payment']),$locale);$this->assertSame(array_keys($base['proof']),array_keys($dict['proof']),$locale);}
 }
}
