<?php

return [
    // Реквизиты для шапки документов. Позже переедут в настройки (K3).
    'org_name' => env('ARHIVE_ORG_NAME', ''),
    'org_responsible' => env('ARHIVE_ORG_RESPONSIBLE', ''),

    // Куда складывать резервные копии: локальный диск + внешний/сетевой.
    'backup_disks' => array_values(array_filter([
        env('BACKUP_DISK_LOCAL', 'backups'),
        env('BACKUP_DISK_NETWORK', 'backups_network'),
    ])),

    // Сколько дней хранить копии (ротация).
    'backup_keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
];
