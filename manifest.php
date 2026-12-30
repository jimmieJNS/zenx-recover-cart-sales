<?php
return [
    'pluginVersion' => 'v4.1.3',
    'pluginName' => 'Recover Cart Sales',
    'pluginDescription' => 'Update to the original Recover Cart Sales: abandoned-cart list with manual bulk email, contacted tracking and recovered-sales report, now combined with automatic reminder sequences (delays, editable templates, optional existing coupon, dry-run recipient review and owner approval before anything can send, opt-outs/unsubscribe, send history, CLI cron). One plugin, one Customers > Recover Cart Sales page with Abandoned Carts / Automatic Reminders / Results tabs. Migrates existing RCS and zenX Abandoned Cart settings/tracking; automatic sending stays off until dry-run approved.',
    'pluginAuthor' => 'JM Ivler et al.; zenX update by JNS',
    'pluginId' => 0,
    'pluginHomePage' => 'https://github.com/jimmieJNS/zenx-recover-cart-sales',
    'changelog' => 'v4.1.3 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error); uninstall configuration-group cleanup. v4.1.2 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility: executeUpgrade signature compatible with 2.0.0/2.0.1 installer base; configuration key helpers wrapped for 2.0.0; v4.1.1 Auto-delete send history older than merchant-set days (default 14, 0=off) on admin load and hourly cron; history rows only, audit count in settings. v4.1.0 Combined update: original Recover Cart Sales manual tool + zenX Abandoned Cart automatic reminders in one encapsulated plugin. Single admin page with tabs; manual sends respect opt-outs and are recorded in send history; delete/set-contacted/send are POST + security token; output escaped; skip-matched/ignore-sessions/match-all-dates settings honored as documented; installer preserves existing RCS and automatic settings (never wipes configuration) and migrates zenX Abandoned Cart installs. Automatic sending remains off/unapproved until dry-run reviewed and approved.',
    'github_repo' => 'https://github.com/jimmieJNS/zenx-recover-cart-sales',
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'pluginGroups' => [],
    'removesOldVersions' => true,
];
