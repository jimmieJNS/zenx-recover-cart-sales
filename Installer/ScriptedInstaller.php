<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

/**
 * Recover Cart Sales v4.1.0 installer (combined zenX update).
 *
 * Idempotent and non-destructive:
 * - Creates scart + automatic-reminder tables if missing; never drops data.
 * - Inserts only missing RCS_* (original) and ZENX_ABANDONED_CART_*
 *   (automatic reminders) settings, all in the single original
 *   "Recover Cart Sales" configuration group. Existing values, scart
 *   history, reminder tracking, opt-outs and approval state are preserved.
 *   (The classic install_rcs.php could delete/recreate the RCS config
 *   group; this installer never does that.)
 * - Migrates a zenX Abandoned Cart (JnsAbandonedCart) install: its menu
 *   entry is replaced by Customers > Recover Cart Sales and its
 *   plugin_control row is removed so Plugin Manager shows one plugin.
 *   Do NOT uninstall JnsAbandonedCart first (that deletes its settings);
 *   install this plugin, then delete the old plugin folder and update
 *   the cron path. Classic Recover Cart Sales webroot files should also
 *   be removed after installing (see README) so the encapsulated pages
 *   are the ones that load.
 * - Fresh installs start with automatic sending OFF and unapproved.
 * Uninstall removes menu entries and all RCS and ZENX_ABANDONED_CART
 * settings; tables are kept (purge SQL in README).
 */
class ScriptedInstaller extends ScriptedInstallBase
{
    /** Original Recover Cart Sales settings: key => [title, default, description, sort, set_function, use_function] */
    /** ScriptedInstallHelpers (addConfigurationKey/deleteConfigurationKeys)
     *  arrived in Zen Cart 2.0.1; on 2.0.0 do the same work directly. */
    private function zenxAddConfigurationKey(string $key, array $properties): void
    {
        if (method_exists($this, 'addConfigurationKey')) {
            $this->addConfigurationKey($key, $properties);
            return;
        }
        global $db;
        $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
        if (!$exists->EOF) return;
        $data = ['configuration_key' => $key, 'date_added' => 'now()'];
        foreach (['configuration_title', 'configuration_value', 'configuration_description',
                  'configuration_group_id', 'sort_order', 'use_function', 'set_function',
                  'val_function'] as $field) {
            if (isset($properties[$field])) $data[$field] = $properties[$field];
        }
        zen_db_perform(TABLE_CONFIGURATION, $data);
    }

    private function zenxDeleteConfigurationKeys(array $keys): void
    {
        if (method_exists($this, 'deleteConfigurationKeys')) {
            $this->deleteConfigurationKeys($keys);
            return;
        }
        if (empty($keys)) return;
        global $db;
        $list = implode("','", array_map(static fn ($v) => $db->prepare_input((string)$v), $keys));
        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key IN ('" . $list . "')");
    }

    private static function rcsDefs(): array
    {
        $bool = "zen_cfg_select_option(array('true', 'false'),";
        return [
            'RCS_BASE_DAYS' => ['Look back days', '30', 'Number of days to look back from today for abandoned carts.', 10, null, null],
            'RCS_REPORT_DAYS' => ['Sales Results Report days', '90', 'Number of days the sales results report takes into account. The more days the longer the SQL queries!.', 15, null, null],
            'RCS_EMAIL_TTL' => ['Contacted History Limit', '90', 'Number of days to give for Contacted emails before they no longer show as being sent', 20, null, null],
            'RCS_EMAIL_FRIENDLY' => ['Personalized E-Mails', 'true', "If <b>true</b> then the customer's name will be used in the greeting. If <b>false</b> then a generic greeting will be used.", 30, $bool, null],
            'RCS_EMAIL_COPIES_TO' => ['E-Mail Copies to', '', 'If you want copies of emails that are sent to customers by RCS, enter the email address here. If empty no copies are sent', 35, null, null],
            'RCS_SHOW_ATTRIBUTES' => ['Show Attributes', 'true', 'Controls display of item attributes.<br /><br />Some sites have attributes for their items.<br /><br />Set this to <b>true</b> if yours does and you want to show them, otherwise set to <b>false</b>.', 40, $bool, null],
            'RCS_CHECK_SESSIONS' => ['Ignore Customers with Sessions', 'false', 'If you want the tool to ignore customers with an active session (ie, probably still shopping) set this to <b>true</b>.<br /><br />Setting this to <b>false</b> will operate in the default manner of ignoring session data &amp; using less resources', 41, $bool, null],
            'RCS_CHECK_REPEAT' => ['Ignore Repeat Customers', 'false', 'Setting this to true will cause recover cart sales to ignore abandoned carts by repeat customers', 45, $bool, null],
            'RCS_CURCUST_COLOR' => ['Current Customer Color', '0000FF', 'Color for the word/phrase used to notate a current customer<br /><br />A current customer is someone who has purchased items from your store in the past.', 50, null, null],
            'RCS_UNCONTACTED_COLOR' => ['Uncontacted Highlight Color', '80FFFF', 'Row highlight color for uncontacted customers.<br /><br />An uncontacted customer is one that you have <i>not</i> used this tool to send an email to before.', 60, null, null],
            'RCS_CONTACTED_COLOR' => ['Contacted Highlight Color', 'FF9FA2', 'Row highlight color for contacted customers.<br /><br />An contacted customer is one that you <i>have</i> used this tool to send an email to before.', 70, null, null],
            'RCS_MATCHED_ORDER_COLOR' => ['Matching Order Highlight', '9FFF22', 'Row highlight color for entrees that may have a matching order.<br /><br />An entry will be marked with this color if an order contains one or more of an item in the abandoned cart <b>and</b> matches either the cart\'s customer email address or database ID.', 72, null, null],
            'RCS_SKIP_MATCHED_CARTS' => ['Skip Carts w/Matched Orders', 'true', 'To ignore carts with an a matching order set this to <b>true</b>.<br /><br />Setting this to <b>false</b> will cause entries with a matching order to show, along with the matching order\'s status.<br /><br />See documentation for details.', 80, $bool, null],
            'RCS_AUTO_CHECK' => ['Auto pre-check \'safe\' carts to email', 'true', 'To pre-check the checkboxes for entries which are most likely safe to email (ie, not existing customers, not previously emailed, etc.) set this to <b>true</b>.<br /><br />Setting this to <b>false</b> will leave all entries unchecked (you will have to check each entry you want to send an email for).', 82, $bool, null],
            'RCS_CARTS_MATCH_ALL_DATES' => ['Match orders from any date', 'true', 'If <b>true</b> then any order found with a matching item will be considered a matched order.<br /><br />If <b>false</b> only orders placed after the abandoned cart are considered.', 84, $bool, null],
            'RCS_PENDING_SALE_STATUS' => ['Lowest Pending sales status', '1', 'The highest Order-Status value that an order can have and still be considered pending. Any value higher than this will be considered by RCS as sale which completed.<br /><br />(Assumes order-status values are numerically sequential to match fulfillment processes. RCS is only aware of the status-id-number.) See documentation for details.', 85, 'zen_cfg_pull_down_order_statuses(', 'zen_get_order_status_name'],
            'RCS_REPORT_EVEN_STYLE' => ['Report Even Row CSS Style', 'dataTableRow', 'Style for even rows in results report. Typical options are <i>dataTableRow</i> and <i>attributes-even</i>.', 90, null, null],
            'RCS_REPORT_ODD_STYLE' => ['Report Odd Row CSS Style', '', 'Style for odd rows in results report. Typical options are blank (ie, no entry) and <i>attributes-odd</i>.', 92, null, null],
        ];
    }

    protected function executeInstall()
    {
        global $db;
        require_once dirname(__DIR__) . '/catalog/includes/classes/JnsRecoverCartSalesManager.php';
        $manager = new JnsRecoverCartSalesManager();
        $manager->ensureSchema();
        $groupId = $manager->configGroupId();

        // Original RCS settings: insert missing only, preserve existing.
        foreach (self::rcsDefs() as $key => [$title, $default, $desc, $sort, $setFn, $useFn]) {
            if ($manager->rawConfig($key) !== null) continue;
            $props = [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => $desc,
                'configuration_group_id' => $groupId,
                'sort_order' => $sort,
            ];
            if ($setFn !== null) $props['set_function'] = $setFn;
            if ($useFn !== null) $props['use_function'] = $useFn;
            $this->zenxAddConfigurationKey($key, $props);
        }

        // Automatic-reminder settings (zenX Abandoned Cart keys, preserved
        // on migration so approval/tracking carry over).
        $legacy = [
            'DELAY_DAYS' => 'JNS_ABANDONED_CART_DELAY_DAYS',
            'INTERVAL2_DAYS' => 'JNS_ABANDONED_CART_INTERVAL_DAYS',
            'MAX_REMINDERS' => 'JNS_ABANDONED_CART_MAX_REMINDERS',
            'MAX_AGE_DAYS' => 'JNS_ABANDONED_CART_MAX_AGE_DAYS',
            'MAX_PER_RUN' => 'JNS_ABANDONED_CART_MAX_PER_RUN',
            'SUBJECT1' => 'JNS_ABANDONED_CART_SUBJECT',
        ];
        $sort = 100;
        foreach (JnsRecoverCartSalesManager::settingDefs() as $short => [$title, $default]) {
            $key = JnsRecoverCartSalesManager::PREFIX . $short;
            if ($manager->rawConfig($key) !== null) { $sort++; continue; }
            $value = $default;
            if (isset($legacy[$short])) {
                $old = $manager->rawConfig($legacy[$short]);
                if ($old !== null && $old !== '') $value = $old;
            }
            if ($short === 'SENDER_NAME') $value = (string)$manager->rawConfig('STORE_NAME', 'Store');
            if ($short === 'SENDER_EMAIL' || $short === 'REPLY_TO') {
                $value = (string)($manager->rawConfig('EMAIL_FROM') ?: $manager->rawConfig('STORE_OWNER_EMAIL_ADDRESS', ''));
            }
            if ($short === 'STORE_ADDRESS') $value = trim(strip_tags((string)$manager->rawConfig('STORE_NAME_ADDRESS', '')));
            if ($short === 'SECRET') $value = bin2hex(random_bytes(32));
            if ($short === 'ENABLED' || $short === 'APPROVED') $value = '0';
            $this->zenxAddConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $value,
                'configuration_description' => 'Automatic reminders: managed in Customers > Recover Cart Sales > Automatic Reminders tab.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        if (trim((string)$manager->rawConfig(JnsRecoverCartSalesManager::PREFIX . 'SECRET', '')) === '') {
            $manager->saveSetting('SECRET', bin2hex(random_bytes(32)));
        }

        // One group: move any automatic settings still in the old zenX
        // Abandoned Cart group into the Recover Cart Sales group, then
        // remove the old group if it is empty.
        $oldGroup = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title='zenX Abandoned Cart' LIMIT 1");
        if (!$oldGroup->EOF) {
            $oldId = (int)$oldGroup->fields['configuration_group_id'];
            if ($oldId !== $groupId) {
                $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_group_id=" . $groupId
                    . " WHERE configuration_group_id=" . $oldId
                    . " AND configuration_key LIKE '" . JnsRecoverCartSalesManager::PREFIX . "%'");
                $left = $db->Execute("SELECT COUNT(*) AS c FROM " . TABLE_CONFIGURATION
                    . " WHERE configuration_group_id=" . $oldId);
                if ((int)$left->fields['c'] === 0) {
                    $db->Execute("DELETE FROM " . TABLE_CONFIGURATION_GROUP
                        . " WHERE configuration_group_id=" . $oldId);
                }
            }
        }

        // Admin pages: one Customers page (tabs), Reports results tab,
        // Configuration > Configure RCS. Replaces both predecessor menus.
        zen_deregister_admin_pages([
            'customersJnsAbandonedCart', 'recover_cart_sales',
            'stats_recover_cart_sales', 'config_recover_cart_sales',
        ]);
        zen_register_admin_page('recover_cart_sales', 'BOX_TOOLS_RECOVER_CART',
            'FILENAME_RECOVER_CART_SALES', '', 'customers', 'Y', 93);
        zen_register_admin_page('stats_recover_cart_sales', 'BOX_REPORTS_RECOVER_CART_SALES',
            'FILENAME_STATS_RECOVER_CART_SALES', 'tab=results', 'reports', 'Y', 200);
        zen_register_admin_page('config_recover_cart_sales', 'BOX_CONFIG_RECOVER_CART_SALES',
            'FILENAME_CONFIGURATION', 'gID=' . $groupId, 'configuration', 'Y', 77);
        foreach (['recover_cart_sales', 'stats_recover_cart_sales', 'config_recover_cart_sales'] as $pageKey) {
            $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
                . " (profile_id, page_key) VALUES (1, '" . $pageKey . "')");
        }
        $db->Execute("DELETE FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key='customersJnsAbandonedCart'");

        // Migration: retire the zenX Abandoned Cart plugin registration so
        // Plugin Manager shows the single combined plugin. Settings and
        // tables above are already preserved; the old folder can be deleted.
        if (defined('TABLE_PLUGIN_CONTROL')) {
            $db->Execute("DELETE FROM " . TABLE_PLUGIN_CONTROL . " WHERE unique_key='JnsAbandonedCart'");
        }
        $versionsTable = DB_PREFIX . 'plugin_control_versions';
        $check = $db->Execute("SHOW TABLES LIKE '" . str_replace('_', '\\_', $versionsTable) . "'");
        if (!$check->EOF) {
            $db->Execute("DELETE FROM `" . $versionsTable . "` WHERE unique_key='JnsAbandonedCart'");
        }

        parent::executeInstall();
        return true;
    }

    protected function executeUpgrade($oldVersion = null)
    {
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
        return true;
    }
    /** Remove this plugin's Configuration section once its keys are
     *  gone. Only deletes the group row when no configuration rows
     *  remain in it, so a shared group (e.g. the common "zenX"
     *  group) survives while another plugin still uses it. */
    private function zenxDeleteEmptyConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $db->Execute("DELETE FROM " . $groupTable
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'"
            . " AND NOT EXISTS (SELECT 1 FROM " . $configTable
            . " WHERE " . $configTable . ".configuration_group_id = "
            . $groupTable . ".configuration_group_id)");
    }

    /** Hide this plugin's Configuration section on uninstall while
     *  keeping its setting values for a reinstall (documented in
     *  README/INSTRUCTIONS, with purge SQL there). */
    private function zenxHideConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $db->Execute("UPDATE " . $groupTable . " SET visible = 0"
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'");
    }



    protected function executeUninstall()
    {
        require_once dirname(__DIR__) . '/catalog/includes/classes/JnsRecoverCartSalesManager.php';
        zen_deregister_admin_pages([
            'customersJnsAbandonedCart', 'recover_cart_sales',
            'stats_recover_cart_sales', 'config_recover_cart_sales',
        ]);
        $keys = array_keys(self::rcsDefs());
        foreach (array_keys(JnsRecoverCartSalesManager::settingDefs()) as $short) {
            $keys[] = JnsRecoverCartSalesManager::PREFIX . $short;
        }
        $this->zenxDeleteConfigurationKeys($keys);
        $this->zenxDeleteEmptyConfigurationGroup('zenX Abandoned Cart');
        parent::executeUninstall();
        return true;
    }
}
