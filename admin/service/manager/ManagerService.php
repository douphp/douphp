<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * 版权所有 2013-2026 漳州豆壳网络科技有限公司，并保留所有权利。
 * 网站地址: http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * 这不是一个自由软件！您只能在遵守授权协议前提下对程序代码进行修改和使用；不允许对程序代码以任何形式任何目的的再发布。
 * 授权协议: http://www.douphp.com/license.html
 * ------------------------------------------------------------------------------------
 * Author: DouCo® Co.,Ltd.
 * Release Date: 2026-12-12
 */

namespace Dou\Admin\Service\Manager;

use Dou\Admin\Model\Manager\Manager;
use Dou\Admin\Model\Manager\ManagerAdminLog;
use Dou\Admin\Service\Menu\AdminMenuService;
use Dou\Admin\Service\Auth\AuthService;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\Admin\AdminLogDetail;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Util;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 管理员账号维护
 *
 * `insert`/`update`/`delete` 与控制器同名；列表/编辑/日志数据用 `build*Data`；
 * 输入格式与唯一性由 ManagerFormRequest 承担；权限与业务阻断在此抛 DomainException。
 */
class ManagerService extends BaseService
{
    /** @var AdminMenuService */
    private $menuService;

    /**
     * @param AdminMenuService $menuService 框架基础菜单元数据
     */
    public function __construct(AdminMenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * 新增页默认数据。
     *
     * @return array
     */
    public function buildManagerDefaultData()
    {
        return array(
            'username' => '',
            'email' => '',
        );
    }

    /**
     * 编辑表单用数据
     *
     * @param int $id
     * @return array|null
     */
    public function buildManagerEditData($id)
    {
        $id = (int) $id;
        if ($id < 1) {
            return null;
        }

        $rowModel = Manager::find($id);
        $row = $rowModel ? $rowModel->getAttributes() : null;
        if (!$row || !is_array($row)) {
            return null;
        }

        return array_intersect_key($row, array_flip(array('id', 'username', 'email', 'action_list')));
    }

    /**
     * 列表用数据
     *
     * @return array
     */
    public function buildManagerListData()
    {
        $managerList = array();
        foreach (Manager::getAllOrdered() as $row) {
            if ($row['action_list'] === 'ALL' || $row['action_list'] === 'ADMIN') {
                $type = lang('manager_type_' . strtolower($row['action_list']));
            } else {
                $type = lang('manager_type_defined');
            }
            $managerList[] = array(
                'admin_id' => $row['id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'type' => $type,
                'created_at' => date('Y-m-d', strtotime($row['created_at'])),
                'last_login' => date('Y-m-d H:i:s', $row['last_login']),
            );
        }

        return $managerList;
    }

    /**
     * 新增管理员并记录审计。
     *
     * @param array $data 已校验表单
     * @return int 新账号 ID
     */
    public function insert(array $data)
    {
        if (!AuthService::validNewPassword($data['password'])) {
            throw new DomainException(lang('manager_password_cue'), route('admin.manager.create'));
        }
        return $this->withLockedManagers(function ($actor, $accounts) use ($data) {
            if ($actor['action_list'] !== 'ALL') {
                throw new DomainException(lang('without'), route('admin.manager'));
            }

            $username = trim((string) $data['username']);
            $email = isset($data['email']) ? trim((string) $data['email']) : '';
            $this->ensureUniqueAccount($username, $email);
            $actionList = $this->validatedActionList($data['action'], $data);
            $model = Manager::create(array(
                'username' => $username,
                'email' => $email,
                'password' => password_hash($data['password'], PASSWORD_BCRYPT),
                'action_list' => $actionList,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $id = (int) $model->getKey();
            if (!$id) {
                throw new \RuntimeException('manager_insert_failed');
            }
            $this->auditAccount($actor, AdminLogAction::CREATE, $id, $username, ' + ' . $actionList);
            return $id;
        });
    }

    /**
     * 更新管理员资料并撤销受影响的凭据。
     *
     * @param array $data 已校验表单
     * @return void
     */
    public function update(array $data)
    {
        $id = (int) $data['id'];
        $newPassword = isset($data['password']) ? $data['password'] : '';
        if ($newPassword !== '' && !AuthService::validNewPassword($newPassword)) {
            throw new DomainException(lang('manager_password_cue'), route('admin.manager.edit', array('id' => $id)));
        }

        $result = $this->withLockedManagers(function ($actor, $accounts) use ($data, $id, $newPassword) {
            if (!isset($accounts[$id])) {
                throw new DomainException(lang('illegal'), route('admin.manager'));
            }
            $account = $accounts[$id];
            $super = $actor['action_list'] === 'ALL';
            $self = (int) $actor['id'] === $id;
            $action = isset($data['action']) ? $data['action'] : '';
            if (!$super && (!$self || $action !== '' || !empty($data['action_list']))) {
                throw new DomainException(lang('without'), route('admin.manager'));
            }
            if ($self && !AuthService::verifyStoredPassword(isset($data['old_password']) ? (string) $data['old_password'] : '', $account['password'])) {
                return false;
            }

            $username = $super ? trim((string) $data['username']) : $account['username'];
            $email = isset($data['email']) ? trim((string) $data['email']) : '';
            $this->ensureUniqueAccount($username, $email, $id);

            $actionList = $action === '' ? $account['action_list'] : $this->validatedActionList($action, $data);
            if ($account['action_list'] === 'ALL' && $actionList !== 'ALL') {
                $this->ensureOtherSuper($accounts, $id);
            }

            $update = array('username' => $username, 'email' => $email, 'action_list' => $actionList);
            if ($newPassword !== '') {
                $update['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
                $update['login_fail_count'] = 0;
                $update['login_locked_at'] = null;
                $update['token'] = '';
                $update['token_expires_at'] = null;
            }
            if ($newPassword !== '' || $email !== $account['email']) {
                $update['reset_token'] = '';
                $update['reset_token_expires_at'] = null;
            }
            if (DB::table('admin')->where('id', $id)->update($update) === false) {
                throw new \RuntimeException('manager_update_failed');
            }
            $permissions = $actionList !== $account['action_list'] ? ' [' . $account['action_list'] . '] → [' . $actionList . ']' : '';
            $this->auditAccount($actor, AdminLogAction::UPDATE, $id, $username, $permissions);
            return true;
        });

        if (!$result) {
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::UPDATE, 0, AdminLogDetail::OLD_PASSWORD_WRONG);
            throw new DomainException(lang('manager_old_password_cue'), route('admin.manager.edit', array('id' => $id)));
        }
    }

    /**
     * 校验角色和可授权限，空的自定义列表只保留本人功能。
     *
     * @param string $action 角色类型
     * @param array $data 管理员资料
     * @return string
     */
    private function validatedActionList($action, array $data)
    {
        if (in_array($action, array('ALL', 'ADMIN'), true)) {
            return $action;
        }
        $permissions = isset($data['action_list']) ? $data['action_list'] : array();
        if ($action !== 'DEFINED' || !is_array($permissions)) {
            throw new DomainException(lang('illegal'), route('admin.manager'));
        }
        $grantable = $this->menuService->grantableNames();
        foreach ($permissions as $permission) {
            if (!in_array($permission, $grantable, true)) {
                throw new DomainException(lang('illegal'), route('admin.manager'));
            }
        }
        return implode(',', array_unique($permissions));
    }

    /**
     * 删除管理员，沿用原有二次确认。
     *
     * @param int $adminId 目标账号 ID
     * @param array $post 表单数据
     * @return array
     */
    public function delete($adminId, array $post)
    {
        return $this->withLockedManagers(function ($actor, $accounts) use ($adminId, $post) {
            if ($actor['action_list'] !== 'ALL' || !isset($accounts[$adminId])) {
                throw new DomainException(lang('without'), route('admin.manager'));
            }
            if ((int) $actor['id'] === (int) $adminId) {
                throw new DomainException(lang('manager_del_wrong'), route('admin.manager'), '3');
            }

            $username = $accounts[$adminId]['username'];
            if (!isset($post['confirm'])) {
                return array(
                    'message' => preg_replace('/d%/Ums', $username, lang('del_check')),
                    'back_url' => route('admin.manager'),
                    'timeout' => '30',
                    'confirm_url' => route('admin.manager.destroy', array('id' => $adminId)),
                );
            }

            if ($accounts[$adminId]['action_list'] === 'ALL') {
                $this->ensureOtherSuper($accounts, $adminId);
            }
            if (!Manager::destroy($adminId)) {
                throw new \RuntimeException('manager_delete_failed');
            }
            $this->auditAccount($actor, AdminLogAction::DELETE, $adminId, $username);
            return array('message' => lang('manager_del_succes'), 'back_url' => route('admin.manager'));
        });
    }

    /**
     * 按主键顺序锁定管理员集合，使互相降权、删除和邮箱查重串行执行。
     *
     * @param callable $callback 账号写入操作
     * @return mixed
     */
    private function withLockedManagers($callback)
    {
        $actorId = (int) auth('admin')->id();
        return DB::transaction(function () use ($callback, $actorId) {
            $accounts = array_column(DB::table('admin')->order('id ASC')->lock()->select(), null, 'id');
            if (!isset($accounts[$actorId])) {
                throw new DomainException(lang('without'), route('admin.index'));
            }
            return $callback($accounts[$actorId], $accounts);
        });
    }

    /**
     * 在写入事务中按数据库排序规则复核用户名和非空邮箱。
     *
     * @param string $username 用户名
     * @param string $email 邮箱
     * @param int $id 编辑时排除的管理员 ID
     * @return void
     */
    private function ensureUniqueAccount($username, $email, $id = 0)
    {
        if (DB::table('admin')->where('id', '<>', $id)->where('username', $username)->value('id')
            || ($email !== '' && DB::table('admin')->where('id', '<>', $id)->where('email', $email)->value('id'))) {
            throw new DomainException(lang('manager_identity_duplicate'), route('admin.index'));
        }
    }

    /**
     * 检查调整目标后是否仍保留其他超级管理员。
     *
     * @param array $accounts 已锁定的账号集合
     * @param int $targetId 要删除或降权的管理员 ID
     * @return void
     */
    private function ensureOtherSuper(array $accounts, $targetId)
    {
        foreach ($accounts as $account) {
            if ((int) $account['id'] !== (int) $targetId && $account['action_list'] === 'ALL') {
                return;
            }
        }
        throw new DomainException(lang('manager_last_super'), route('admin.manager'));
    }

    /**
     * 记录账号维护结果，失败时随账号写入一同回滚。
     *
     * @param array $actor 操作者
     * @param string $action 审计动作
     * @param int $targetId 目标账号 ID
     * @param string $username 目标账号
     * @param string $permissions 权限变化
     * @return void
     */
    private function auditAccount(array $actor, $action, $targetId, $username, $permissions = '')
    {
        $details = '#' . $targetId . ' ' . $username . $permissions;
        if (!audit()->writeAdminLog((int) $actor['id'], $action, 1, $details, '', null, $actor['username'])) {
            throw new \RuntimeException('manager_audit_write_failed');
        }
    }

    /**
     * action 下拉候选（供模板渲染 filter 与控制器白名单校验）。
     *
     * 字典源 = {@see AdminLogAction::all()}；模板侧通过 {@see AdminLogAction::label()}
     * 把方括号字面量翻译为中文显示，value 仍保留字典常量供 SQL where 精确匹配。
     *
     * @return array<int, string>
     */
    public function actionOptions()
    {
        return AdminLogAction::all();
    }

    /**
     * module 下拉候选（供模板渲染 filter 与控制器白名单校验）。
     *
     * 候选源 = `module.column_module` + `module.single_module` + {@see AdminMenuService::basicMenu()}，
     * 即与 {@see AuditService::writeAdminLog} 写入时 `Request::routeModule()` 实际取值集合
     * 最接近的口径。返回的是模块短名（不含语言串），模板侧调 `lang($module)` 翻译为中文。
     *
     * 去重 + 自然顺序，与 {@see adminActionList} 拼"权限勾选"用的口径一致；该方法只产出
     * "模块短名 → 中文 label"的 plain options 结构，不附带勾选状态。
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function moduleOptions()
    {
        $names = array('login' => true);

        foreach ((array) Config::get('module.column_module') as $value) {
            if (!in_array($value, (array) Config::get('module.no_show_menu'))) {
                $names[$value] = true;
            }
        }

        foreach ((array) Config::get('module.single_module') as $value) {
            if (in_array($value, (array) Config::get('module.no_show_menu'))) {
                continue;
            }
            if (in_array($value, (array) Config::get('system.admin_hidden_single', array()), true)) {
                continue;
            }
            $names[$value] = true;
        }

        $basicMenu = $this->menuService->basicMenu();
        if (!Config::get('site.close_douphp_plus', false)) {
            $basicMenu[] = 'module';
        }
        if (!Config::get('site.close_miniprogram', false)) {
            $basicMenu[] = 'miniprogram';
        }
        if (!Config::get('site.pure_mode', false)) {
            $basicMenu[] = 'theme';
        }
        foreach ($basicMenu as $value) {
            $names[(string) $value] = true;
        }

        ksort($names);

        $options = array();
        foreach (array_keys($names) as $name) {
            $label = lang($name);
            $options[] = array(
                'value' => $name,
                'label' => $label !== '' ? $label : $name,
            );
        }
        return $options;
    }

    /**
     * 操作日志列表数据（与 {@see \Dou\Admin\Service\User\LogService::buildUserLogListData}
     * 命名/形状一致，多一个 admin_log 特有的 `module` 维度）。
     *
     * 权限边界：非 ALL 权限管理员无视入参 `$username` / `$adminId`，由本方法强制锁定回
     * 当前登录管理员；即使前端用 query string 显式塞别人的 admin_id 也不会越权读到。
     *
     * @param string $username 管理员账号关键字（精确匹配 admin.username）
     * @param int $adminId 指定管理员（与 username 二选一，admin_id 优先）
     * @param string $action 操作类型，须在 {@see actionOptions()} 内
     * @param string $module 路由模块短名，须在 {@see moduleOptions()} 内
     * @param string $ip 操作 IP（精确匹配）
     * @param string $dateStart YYYY-MM-DD（包含当日 0 点）
     * @param string $dateEnd YYYY-MM-DD（包含当日 23:59:59）
     * @param string $pageUrl 分页 URL（由控制器按原始查询参数拼装）
     * @param int $page
     * @param array $rejectFilter 有输入但未通过对应校验时为 true：`username` / `ip` / `date_start` / `date_end`
     * @return array array('log_list' => array, 'pager' => mixed)
     */
    public function buildManagerLogData($username, $adminId, $action, $module, $ip, $dateStart, $dateEnd, $pageUrl, $page = 1, array $rejectFilter = array())
    {
        $admin = auth('admin')->user();
        $isAll = ($admin['action_list'] === 'ALL');
        $lockedAdminId = $isAll ? 0 : (int) $admin['admin_id'];

        $filter = array(
            'admin_id' => null,
            'actor_username' => '',
            'legacy_admin_id' => 0,
            'action' => '',
            'module' => '',
            'ip' => '',
            'date_start_ts' => null,
            'date_end_ts' => null,
            'force_empty' => false,
        );

        $forceEmpty = !empty($rejectFilter['username'])
            || !empty($rejectFilter['ip'])
            || !empty($rejectFilter['date_start'])
            || !empty($rejectFilter['date_end']);

        if ($forceEmpty) {
            $filter['force_empty'] = true;
        } else {
            $resolvedAdminId = (int) $adminId;
            if (!$isAll) {
                $filter['admin_id'] = $resolvedAdminId > 0 && $resolvedAdminId !== $lockedAdminId ? -1 : $lockedAdminId;
            } elseif ($resolvedAdminId > 0) {
                $filter['admin_id'] = $resolvedAdminId;
            }
            if ($resolvedAdminId <= 0 && $username !== '') {
                $filter['actor_username'] = $username;
                $filter['legacy_admin_id'] = (int) DB::table('admin')->where('username', $username)->value('id');
            }

            if ($action !== '' && in_array($action, AdminLogAction::all(), true)) {
                $filter['action'] = $action;
            }

            if ($module !== '') {
                $allowed = array();
                foreach ($this->moduleOptions() as $opt) {
                    $allowed[] = $opt['value'];
                }
                if (in_array($module, $allowed, true)) {
                    $filter['module'] = $module;
                }
            }

            if ($ip !== '') {
                $filter['ip'] = $ip;
            }

            $filter['date_start_ts'] = $this->parseDateStart($dateStart);
            $filter['date_end_ts'] = $this->parseDateEnd($dateEnd);
        }

        $query = ManagerAdminLog::query();
        if (!empty($filter['force_empty'])) {
            $query->applyForceEmpty();
        } else {
            $query->filterByAdminId($filter['admin_id'])
                ->filterByAction($filter['action'])
                ->filterByModule($filter['module'])
                ->filterByIp($filter['ip'])
                ->filterByDateStartTs($filter['date_start_ts'])
                ->filterByDateEndTs($filter['date_end_ts']);
            if ($filter['actor_username'] !== '') {
                $query->where(function ($match) use ($filter) {
                    $match->where('actor_username', $filter['actor_username']);
                    if ($filter['legacy_admin_id'] > 0) {
                        $match->whereOr(function ($legacy) use ($filter) {
                            $legacy->where('actor_username', 'IS NULL', null)->where('admin_id', $filter['legacy_admin_id']);
                        });
                    }
                });
            }
        }
        $result = $query->applyDefaultOrder()
            ->paginate(15, $page, Util::normalizeQueryString($pageUrl));

        return array('log_list' => self::renderAdminLogRows($result['list']), 'pager' => $result['pager']);
    }

    /**
     * 解析「起始日期」为 0 点时间戳；空串或格式非法返回 null。
     *
     * @param string $value
     * @return int|null
     */
    private function parseDateStart($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value . ' 00:00:00');
        return $ts === false ? null : (int) $ts;
    }

    /**
     * 解析「结束日期」为 23:59:59 时间戳；空串或格式非法返回 null。
     *
     * @param string $value
     * @return int|null
     */
    private function parseDateEnd($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value . ' 23:59:59');
        return $ts === false ? null : (int) $ts;
    }

    /**
     * 优先使用操作者快照，批量补查旧日志记录。
     *
     * @param iterable $models 当前页日志模型
     * @return array
     */
    public static function renderAdminLogRows($models)
    {
        $rows = array();
        $legacyIds = array();
        foreach ($models as $model) {
            $row = $model->toArray();
            if (empty($row['actor_username']) && $row['admin_id'] > 0) {
                $legacyIds[] = (int) $row['admin_id'];
            }
            $rows[] = $row;
        }

        $usernames = $legacyIds ? DB::table('admin')->whereIn('id', array_unique($legacyIds))->column('username', 'id') : array();
        $result = array();
        foreach ($rows as $row) {
            $id = (int) $row['admin_id'];
            if (empty($row['actor_username']) && $id > 0) {
                $row['actor_username'] = isset($usernames[$id]) ? $usernames[$id] : '#' . $id;
            }
            $result[] = self::renderAdminLogRow($row);
        }
        return $result;
    }

    /**
     * admin_log 行渲染（单一字典源）。
     *
     * 业务对象 details 与 AdminLogDetail 离散标签共存于同一列；action 字典常量
     * 经 {@see AdminLogAction::label()} 翻译为 UI 文本，未命中字典的 action 原样返回。
     * module 经语言包翻译为中文模块名，未命中时原样返回（如自定义模块）。
     *
     * 同时被 {@see ManagerService::buildManagerLogData} 与
     * {@see \Dou\Admin\Service\Index\IndexService::getAdminLog} 共用，保证后台
     * manager/log 列表与首页最近日志显示完全一致。
     *
     * @param array $row dou_admin_log 行（含 id/admin_id/action/module/ip/created_at/result/details）
     * @return array Smarty 模板可直接消费的结构
     */
    public static function renderAdminLogRow(array $row)
    {
        $module = isset($row['module']) ? (string) $row['module'] : '';
        $action = isset($row['action']) ? (string) $row['action'] : '';
        $result = isset($row['result']) ? (int) $row['result'] : 0;
        $details = isset($row['details']) ? (string) $row['details'] : '';

        $moduleLabel = $module !== '' ? lang($module) : '';
        if ($moduleLabel === '') {
            $moduleLabel = $module;
        }

        return array(
            'id' => isset($row['id']) ? $row['id'] : 0,
            'created_at' => isset($row['created_at']) && ($createdAtTs = Util::toTimestamp($row['created_at'])) !== null ? date('Y-m-d H:i:s', $createdAtTs) : '',
            'username' => isset($row['actor_username']) ? $row['actor_username'] : '',
            'module' => $moduleLabel,
            'module_raw' => $module,
            'action' => AdminLogAction::label($action),
            'action_raw' => $action,
            'result' => $result,
            'result_text' => $result ? lang('admin_log_result_success') : lang('admin_log_result_fail'),
            'details' => $details,
            'ip' => isset($row['ip']) ? $row['ip'] : '',
        );
    }

    /**
     * 管理员权限勾选列表（供新增/编辑管理员页使用）
     *
     * 可授项集合由 {@see AdminMenuService::grantableNames()} 统一推导（单一事实源），
     * 本方法只负责附加中文名与当前勾选态。
     *
     * @param string $admin_id
     * @return array
     */
    public function adminActionList($admin_id = '')
    {
        $user_action_list = array();

        if ($admin_id) {
            $user_action_list = DB::table('admin')->where('id', $admin_id)->value('action_list');
            $user_action_list = explode(',', $user_action_list);
        }

        $action_list = array();
        foreach ($this->menuService->grantableNames() as $value) {
            $action_list[] = array(
                'value' => $value,
                'name' => lang($value),
                'cur' => in_array($value, $user_action_list),
            );
        }

        return $action_list;
    }
}
