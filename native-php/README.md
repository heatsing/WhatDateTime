# WhatDateTime 原生 PHP V1.0

2026-12-31 · 121 个规范页面。此目录单独运行，不依赖仓库原有的静态站构建。

## 快速预览

单独提供的 WhatDateTime-PHP-Preview.html 用桌面版 Chrome 或 Edge 打开即可。顶部的中文工具栏仅出现在离线文件中。可选择全部 109 页，手机视图最大宽度为 390 像素。离线文件在浏览器内运行 PHP 8.3.11，禁用外部网络请求。外部链接和统计不启用。AMP 视图沿用相同的 PHP 模板，离线时由本地代码代替远程脚本处理表单。AMP 的时钟显示打开页面那一刻的时间。点击 Open live clock 可看实时跳动。

## 运行原生站点

建议 64 位 PHP 8.3 或 8.4，启用标准 JSON、日期和时区功能。不依赖 WordPress、MySQL、Node.js、Composer 或插件。在解压后的项目根目录运行以下命令。

~~~sh
php -S 127.0.0.1:8090 -t public router.php
~~~

在同一台电脑打开 http://127.0.0.1:8090/ 。仅 public 目录作为网页根目录。按 Ctrl+C 结束服务。若未安装 PHP，可以直接使用上面的 HTML 预览文件。

| 本机验收路径 | 预期结果 |
| --- | --- |
| /timezone-converter | 选 2026-12-28，纽约 15:00 对应伦敦 20:00 |
| /timezone-converter?amp=1 | AMP 模板，选择输入后在自适应计算器显示结果。此入口使用 AMP 官方 CDN |
| /timezone-converter | 301 到 /timezone-converter |
| /tokyo-to-new-york-time | 301 后自动选中东京与纽约 |
| /30-days-ago | 301 后填入 30 天并选择减法 |
| /days-between-january-2-2026-and-january-4-2026 | 301 后带入两个日期 |
| /sitemap.xml | 121 个规范地址，含三个独立计算工具参数，不含自定义结果页 |
| /robots.txt | 默认禁止抓取 |

站点默认开启预览保护，返回 noindex，关闭统计。正常页面的 canonical 使用正式域名，AMP 版本指回同一个规范页面。新站代码没有自动部署任务。WDT_ENV 未设置或值为 preview 时均保持预览模式。正式站设置 WDT_ENV=production。若主机未提供环境变量，请使用独立的正式版入口。

## 页面管理

共 121 个规范页面，详见 [保留清单](PAGES.md)。首页 1 页、当月日历 1 页、时区地图 1 页、节假日 1 页、计算工具 15 页、时长计时器 1 页、时钟小部件 6 页、世界时钟及地区目录 7 页、城市时钟 82 页、网站说明 6 页。城市列表和工具快捷选项不再产生独立的两地转换结果页。

- app/Site.php、data/pages.json 与 data/calculator-modes.json 管理主页面和站内搜索。
- data/cities.json 管理城市时钟、地区和时区。新增城市会增加一个城市时钟页面。
- app/Calculator.php、Tools.php、ZoneRules.php 共用日期和时区计算逻辑。时区规则取决于运行 PHP 的时区数据库，离线引擎与正式服务器的数据库版本有可能不同。
- app/Converter.php 管理 370 组快捷转换、双时钟和说明。表单可由 PHP 直接处理，普通页面的交互脚本支持自动换算、交换与夏令时重复时刻选择。
- app/Amp.php 渲染 AMP 视图。Alpine.js 3.14.9 随站点本地加载，用于切换手机菜单。中文预览工具栏和浏览器内置 PHP 引擎不进入网站代码。
- views、public/assets 管理布局、脚本、样式和字体。第三方字体和 Alpine.js 的授权文件随资源保留。

## 旧链接

app/Legacy.php 与 data/legacy.json 覆盖 10,154 个已核对的旧地址。按实际用途合并，目标页直接返回 200。原城市和日期通过 URL 的 # 片段带入，不生成新页面。自动填入需要浏览器启用 JavaScript。/countdown 和 /calculators/countdown 直接 301 到 /countdown-timer。不存在的路径返回 404。

| 旧地址族 | 数量 | 301 目标 |
| --- | ---: | --- |
| 两地时区组合 | 5,964 | /timezone-converter |
| 城市转换目录及分页 | 142 | /timezone-converter |
| 相对日期或时间及其目录 | 2,546 | /date-calculator |
| 工作日及其目录 | 1,002 | /business-days |
| 指定起止日期 | 500 | /time-difference |

旧编号站点地图、旧站点地图索引与 WordPress 主站点地图永久跳转到 /sitemap.xml。未匹配的 XML 文件仍返回 404。已退役的 WordPress 文章 ID、附件、搜索、预览和订阅请求不再呈现首页。新的城市时钟使用地图坐标和实际时差选择比较城市，普通页面、AMP 和刷新接口共用同一组换算。更新站点地图的 lastmod 时只记录有实质变化的页面日期，不能随当前时间或常规部署刷新。

## 本地回归测试

~~~sh
php tests/calculations.php
php tests/calendar-modes.php
php tests/city-clocks.php
php tests/pairs.php
php tests/legacy.php
php tests/site.php
~~~

最后一项在回环地址自动启动并关闭独立服务，需要允许 CLI 启动子进程。它检查站点地图、页面、内链、无 JavaScript 表单、API 与跳转。AMP 官方验证器另行执行，未打入源码包。这些测试仅检查本地构建，不能确认线上状态或搜索引擎收录。

## V1.1 分发与离线功能

普通页面与 AMP 页面共用 views/metadata.php 的规范分享链接、1200 × 630 分享图、应用图标和 Google Fonts 样式。服务器使用正式环境时启用 Google Fonts，字体加载失败时使用自托管字体。AMP 保持独立文档，普通页面通过 rel="amphtml" 关联。

PWA 的静态清单位于 public/manifest.webmanifest，Service Worker 只由正式环境的普通页面注册。发布时保留 public/.htaccess 中的清单 MIME 类型和缓存规则。更新离线页应同时递增 public/sw.js 的缓存版本。断网时可使用本地世界时钟，完整计算需要联网。HTTP/3 由提供 HTTPS 的主机或 CDN 处理。

## 首页和当月日历

首页的城市和国家时间随当地夏令时更新。跨时区国家显示所链接城市的时间。时区缩写使用转换器中的固定偏移。时间列表之后依次展示英文说明、常见问题和工具目录。

/calendar 的标题为 Calendar，月历下方提供英文说明和常见问题。交互版按浏览器本地日期显示当月，复制的月份链接用 #YYYY-MM 指定年月。AMP 和禁用脚本时显示服务器渲染的 UTC 月历。旧的 /calculators/calendar 链接永久跳转到 /Calendar-Generator，并保留查询参数。/Calendar-Generator（Create calendar）保留指定年月、计算详情及 ISO 周数功能。

## 计算器与时区导航

顶部 Calculators 列出 7 个日期与年龄计算器，Date Tools 直接列出世界时钟、两个计时器和六个小部件，Time Zones 与首页的 12 个时区共用一组链接，打开转换器即预选来源时区。所有普通版和 AMP 页面的正文下方、页尾上方共用一份工具目录，包含 4 组 32 个入口。年龄与纪念日工具归入 Calculators。页尾去掉 All tools 和品牌标语，原 #all-tools 书签仍可跳转。Calendar 包含当月日历、月历生成器、星期查询、每月天数、周次、每年周数和闰年查询。普通版与 AMP 共用 app/Site.php 中的菜单链接及 views/calculator-menu.php。

15 个工具共用年龄计算器的布局和侧栏。普通版的 Other Date Tools 位于桌面右侧栏，手机端随侧栏排到主工具下方。桌面与手机左右固定各留 16%，手机表单和结果卡片排成单列。日期输入和结果分别见 views/date-fields.php、views/date-result.php。普通版和 AMP 使用相同的英文正文与 FAQ。

其中三个计算器通过现有地址的 calc 参数打开。下表的三个完整网址各有独立的规范链接、AMP 页面、正文和常见问题，均进入站点地图。提交表单后的结果页仍标记 noindex。

| 工具 | 入口 | 核对示例 |
| --- | --- | --- |
| Week Number Calculator | /day-of-week?calc=week-number | 2021-01-01 属于 2020 年第 53 周 |
| Anniversary Calculator | /age-calculator?calc=anniversary | 2 月 29 日的纪念日在平年按 2 月 28 日计算 |
| Leap Year Calculator | /weeks-in-year?calc=leap-year | 1900 年为平年，2000 年为闰年 |

## 网址和数据更新

- 计算器链接统一放在根目录，保留 3 个 calc 参数及 /Calendar-Generator 大小写。/time 指向 /countries，六个原 /time/regions/ 地址改为同名一级路径。原 GET 链接 301 保留查询参数，POST 使用 308 保留表单。旧的两地、日期与相对时间链接直达对应工具。
- /countries 使用 data/countries.json 中的 247 个 IANA 参考时区条目。六个地区目录合计 246 项，南极洲只列入国家与地区总表。多时区国家显示代表城市。时间由服务器时区规则计算，普通页面定时刷新。
- /online-timer 按时长计时，/countdown-timer 按指定日期和时区倒计时，旧分享链接保留事件参数。
- 六种小部件分别有独立配置页，共用 views/clock-widgets.php。嵌入代码使用 /assets/time-widget.html，该文件设为 noindex，不加入站点地图。
- /holidays 使用 data/holidays.json 中 2026 到 2029 年的 64 个国家和地区公共假日。从今天起展示至下个月同日前一天，若下个月没有同日则展示至月底。普通版按访客本地日期在午夜更新并保留国家筛选，AMP 和无脚本版按请求时的 UTC 日期渲染。数据更新见 tools/build-holidays.py。未来计划可能变化，发布前需复查并定期重新生成。
- /time-zone-map 的城市点使用 IANA zone.tab 和城市中心坐标，选取 82 个现有城市。地图是概览，不能用于判定边界处时区。data/map-shapes.json 按 ODbL 1.0 提供，来源为 © OpenStreetMap contributors、Timezone Boundary Builder 2026f 的 timezones-now.geojson 和 Natural Earth 1:110m 陆地。tools/build-map.py 将边界裁剪至简化海岸线并转换为 1080 × 429 的 SVG 路径。应在时区边界变更时同步更新。偏移与夏令时根据 PHP 的时区数据库动态计算。
