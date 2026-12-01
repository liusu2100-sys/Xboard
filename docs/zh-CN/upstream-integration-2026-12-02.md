# 远程代码整合与测试记录

本轮将 `liusu2100-sys/Xboard` 的最新 `master`（`d826a3b`）与当前项目定制合并，在当前项目目录建立 `integration/xboard-custom-20261202` 进行测试。远程 HEAD 与 11 月 20 日整合基线相同，因此复用本地保留的 `9ce297e` 六个模块提交，再加入近期插件修复和二维码回归测试。

## 版本与备份

- 原归档分支：`codex/project-snapshot-2026-11-18`，提交 `82d3496`。
- 合并前源码备份：`backup/pre-upstream-20261202`，提交 `be9c516`，包含 Epay 1.0.1、EpayV2 和新增测试。
- 独立准备目录：`/home/www/wwwroot/xboard-merge-20261202/upstream`。
- 当前项目目录：`/home/www/wwwroot/www.xboard.com`。
- 私有恢复资料：`/home/www/wwwroot/xboard-merge-20261202/backups/pre-merge`，含数据库导出、环境、编排、旧 vendor 与运行主题；目录权限为 700。
- 管理后台子模块固定为 `ef5f43da335092cbff8fdf0ad7ff9b4d92d7d0d7`。

当前目录的合并提交保留原源码备份和候选整合历史两条父线。原归档分支和旧整合分支保留，未推送远程或合入远程 `master`。

## 合并取舍

| 模块 | 结果 |
| --- | --- |
| 认证与支付框架 | 保留远程邮箱身份、订阅 Token、支付方法绑定及核心插件优先加载修复 |
| 财务与营销 | 复用订单、优惠券、卡密、返佣幂等及余额抵扣后的返佣计算 |
| 设备与节点 | 保留 HTTP、WebSocket、机器模式及设备流量明细适配 |
| 订阅 | 保留 XHTTP/ECH、Mihomo DNS、Reality 指纹和 Sing-box 模板兼容 |
| Epay V1 | 完整合入 1.0.1 修复，部署路径为 `plugins-core/Epay`，测试显式加载核心插件 |
| EpayV2 | 保留为 `plugins/EpayV2` 用户插件，明确纳入 Git 与镜像交付；密钥仍保存在环境数据库 |
| 主题 | Flavor、Rocket 源码及扫码修复保持原样，两套主题重新构建并同步运行资源 |
| Docker | 保留复制当前检出源码的构建方式，精确放行 EpayV2，排除环境文件、SQL 备份和插件安装包 |

## 自动化与二维码验证

- PHP 8.2.36 下最终全部后端测试：103 项、306 个断言通过。
- 其中 Epay 专项覆盖成功状态、商户、签名、金额及手续费、支付配置、重复通知和恶意参数。
- 新增 `tests/Feature/SubscriptionQrCodeTest.php`，覆盖 13 种目标格式、域名回退、Shadowrocket/Hiddify 导入编码和缓存隔离。
- Flavor 与 Rocket 的 `npm ci`、`npm run build` 均通过。
- 对 13 种目标、订阅及导入两种模式共 26 组内容，使用独立解码器验证后端 SVG 和前端降级二维码，共 52 次往返内容一致。
- 原有二维码相关 10 个实现文件与合并前源码逐字节一致。

二维码解码工具及结果保存在独立目录的 `tools/` 和 `verification/`，测试使用虚构订阅 Token。该结果证明图像内容可正确解码；实际手机客户端的唤起和扫描仍需按设备验证。

## 数据库演练

使用当前数据库的独立 MySQL 5.7.44 副本演练升级。本次待执行迁移只有：

```text
2026_05_30_000000_rename_refund_amount_to_surplus_credit
2026_11_02_000001_normalize_user_email_identity
```

首次执行成功，第二次无待迁移项。12 张业务表的行数与归一化逐行指纹保持一致，覆盖用户、订单、支付、套餐、优惠券、卡密、邀请、工单等。比较时将 `refund_amount` 与 `surplus_credit` 视为同一字段，邮箱按新规范归一化，并排除更新时间和预期重置时间回填字段。

当前项目已在停止本项目写入服务并再次导出数据库后完成同样的两项迁移；启动服务前，12 张业务表的行数与归一化指纹再次核对一致。恢复旧代码时必须配套恢复升级前数据库，不能只切分支。

## 当前环境运行方式

测试镜像为 `xboard-integration:merge-20261202`，PHP 8.2.36。标准 Dockerfile 的远程基础层下载停滞，本次通过独立 `Dockerfile.local-test` 复用已验证的本地运行镜像，清空镜像内旧应用后复制候选源码重新安装生产依赖。标准 Dockerfile 保持原有可移植构建方式。

当前站点继续使用原 host 网络、7001 端口、现有 Redis 卷及独立 Web/Horizon/WebSocket 服务。当前编排使用 `docker-php-entrypoint` 执行已指定的角色命令，数据库迁移统一由维护步骤执行，避免多服务入口并发执行 `xboard:update` 或相互清理 PID 文件。

本次不额外启动新的调度进程，现有调度配置保留；后续切换到统一 Supervisor 或单独 scheduler 时需确认只运行一份任务。

## 恢复与验收

切换前先停止本项目的 Web、Horizon、WebSocket，保存最后数据库导出；保留 Redis 容器和所有其他项目服务。源码合并后替换已验证的 vendor、更新管理后台子模块与运行主题，执行迁移，再启动本项目服务。

恢复时使用 `backup/pre-upstream-20261202` 配合私有目录中的旧 vendor、编排、主题和升级前数据库，保持代码、依赖与表结构一致。备份环境文件含业务密钥，不应纳入 Git、插件包或镜像。

最终已核对首页、管理员后台、两套主题静态资源均返回 200，订阅二维码接口拒绝未登录访问，EpayV2 回跳正确定位测试订单。HTTPS 检查通过本机域名映射请求原反向代理，未验证外部网络或证书链。真实支付回调及手机客户端导入仍需实际设备和支付渠道验收。

## 运行验证发现的队列兼容问题

首次当前目录合并提交为 `eec3acd`，源代码与数据库迁移均成功，首页、后台、主题资源和支付回跳验证正常，但实际启动队列发现旧 Horizon 的 `horizon:work` 缺少新 Laravel 所需的 `stop-when-empty-for` 参数。该问题已由[官方 Horizon 修复](https://github.com/laravel/horizon/commit/be74bc4)处理。

将 `laravel/horizon` 最低约束升为 `^5.47`，最终锁定 `v5.52.0`，Laravel 主框架仍为 `v12.73.0`。新增 `tests/Feature/HorizonWorkerCompatibilityTest.php`，在独立 Redis 上实际启动一次空队列，确认旧依赖下失败、升级后正常退出，避免仅依赖 `horizon:status` 误判工作进程健康。

依赖审计另发现四个 Symfony 包受 2026-11-25 公告影响；在现有版本约束内更新 HTTP Client、HTTP Kernel、Mailer、Routing 及必要关联项，最终 Composer 审计为 0 条安全公告、0 个废弃包。版本明细与审计结果保存在独立目录 `verification/`。

最终测试镜像按更新后的锁文件重新构建，不直接修改 vendor 中的第三方源码。当前目录已应用同一套依赖并重新启动本项目 Web、Horizon、WebSocket 服务；三个容器均正常运行且重启次数为 0。Horizon 的 11 个工作进程在两次检查中保持稳定，专用空队列的实际工作命令正常退出。

当前目录最终复测为 103 项测试、306 个断言通过，使用内存 SQLite 与独立 Redis。环境文件与切换前备份逐字节一致，管理员凭据和支付配置未作修改。仅用于演练的 Web、MySQL、Redis 容器及其专用网络在验收后移除，独立源码、验证报告和私有恢复资料保留。
