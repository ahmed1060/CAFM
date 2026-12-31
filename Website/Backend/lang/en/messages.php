<?php

return [
    'app' => [
        'update_required' => 'This version of the app no longer works. Please update it and try again.',
    ],
    'import' => [
        'made_for_site' => 'This file was made for ":file_site", not ":site". Choose ":file_site" to import it, or download the template of ":site" and fill that one.',
        'made_for_another_site' => 'This file was made for another site. Download the template of ":site" and fill that one.',
    ],
    'site' => [
        'created_successfully' => 'Site created successfully',
        'updated_successfully' => 'Site updated successfully',
        'deleted_successfully' => 'Site deleted successfully',
        'not_found' => 'Site not found',
        'manager_assigned_successfully' => 'Site manager assigned successfully',
    ],
    'zone' => [
        'created_successfully' => 'Zone created successfully',
        'updated_successfully' => 'Zone updated successfully',
        'deleted_successfully' => 'Zone deleted successfully',
        'not_found' => 'Zone not found',
    ],
    'building' => [
        'created_successfully' => 'Building created successfully',
        'updated_successfully' => 'Building updated successfully',
        'deleted_successfully' => 'Building deleted successfully',
        'not_found' => 'Building not found',
    ],
    'department' => [
        'created_successfully' => 'Department created successfully',
        'updated_successfully' => 'Department updated successfully',
        'deleted_successfully' => 'Department deleted successfully',
        'not_found' => 'Department not found',
    ],
    'user' => [
        'sign_in_unlocked' => 'This user can sign in again now',
        'permissions_updated' => 'The user\'s permissions were saved.',
        'super_admin_has_all' => 'A super admin already has every permission.',
        'created_successfully' => 'User created successfully',
        'updated_successfully' => 'User updated successfully',
        'deleted_successfully' => 'User deleted successfully',
        'not_found' => 'User not found',
    ],
    'company' => [
        'max_sites_reached' => 'This company has reached its maximum number of sites (:max).',
        'max_assets_reached' => 'This company has reached its maximum number of assets (:max). Current count: :current.',
        'max_users_reached' => 'This company has reached its maximum number of users (:max).',
    ],
    'corrective' => [
        'deleted' => 'Request deleted. It is kept in the activity log.',
        'parts_still_out' => 'Spare parts issued on this request have not been returned, so it can\'t be deleted. Close it instead.',
    ],
    'incident' => [
        'building_not_at_site' => 'The building must be at the incident\'s site.',
        'floor_not_in_building' => 'The floor must be in the chosen building.',
    ],
];
