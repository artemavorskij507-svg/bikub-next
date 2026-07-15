<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Permission,Role};
use Spatie\Permission\PermissionRegistrar;
class NotificationsControlPermissionSeeder extends Seeder {
 public function run():void {
  $map=[
   'owner'=>['admin.notifications.manage'],
   'admin'=>['admin.notifications.manage'],
  ];
  foreach(array_unique(array_merge(...array_values($map))) as $permission)Permission::findOrCreate($permission,'web');
  foreach($map as $role=>$permissions)Role::findOrCreate($role,'web')->givePermissionTo($permissions);
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
