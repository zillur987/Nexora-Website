<?php
namespace Database\Seeders;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
class RolePermissionSeeder extends Seeder {
 public function run(): void {
  $items=[
   ['name'=>'View dashboard','slug'=>'dashboard.view','group'=>'Dashboard'],
   ['name'=>'View users','slug'=>'users.view','group'=>'Users'],
   ['name'=>'Create users','slug'=>'users.create','group'=>'Users'],
   ['name'=>'Edit users','slug'=>'users.edit','group'=>'Users'],
   ['name'=>'Delete users','slug'=>'users.delete','group'=>'Users'],
   ['name'=>'View roles','slug'=>'roles.view','group'=>'Roles'],
   ['name'=>'Create roles','slug'=>'roles.create','group'=>'Roles'],
   ['name'=>'Edit roles','slug'=>'roles.edit','group'=>'Roles'],
   ['name'=>'Delete roles','slug'=>'roles.delete','group'=>'Roles'],
   ['name'=>'Manage settings','slug'=>'settings.manage','group'=>'Settings'],
  ];
  foreach($items as $item) Permission::updateOrCreate(['slug'=>$item['slug']],$item);
  $role=Role::updateOrCreate(['slug'=>'super-admin'],['name'=>'Super Admin','description'=>'Full system access.','is_system'=>true]);
  $role->permissions()->sync(Permission::pluck('id'));
  $user=User::firstOrCreate(['email'=>'admin@example.com'],['name'=>'Administrator','password'=>'ChangeMe123!']);
  $user->roles()->syncWithoutDetaching([$role->id]);
 }
}
