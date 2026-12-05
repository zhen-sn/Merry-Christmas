# Merry Christmas · 极光圣诞树

一棵可以写祝福、挂回忆照片、换布置、放音乐的 3D 圣诞树。填一个称呼就能生成属于你的 5 位专属地址，把这个页面发给谁，谁就能打开你的这棵树。

在线效果基于 React 19 + Three.js r181 + Vite 6，后端用 PHP 8.2 + SQLite，一套代码万人共用，每个地址的数据各自独立、互不干扰。

---

## 功能

- **3D 圣诞树**：粒子光点、飘雪、彩灯、礼物盒、铃铛，开场有极光动画
- **定制祝福**：改称呼和祝福语，实时显示
- **回忆相册**：上传 JPG / PNG / WEBP 照片，相框挂在树旁
- **圣诞布置**：调粒子数、装饰数量、主色/点缀色/铃铛色，支持「飘浮 / 圣诞树」两种模式
- **背景音乐**：上传本地 MP3 / M4A / WAV / OGG / WEBM，自动播放开关
- **手势控制**：摄像头识别手势操控（需浏览器授权摄像头）
- **一键建站**：`add.php` 填名字 → 生成 5 位 slug → 直接进入你的树页面
- **数据隔离**：每个 slug 独立数据库记录 + 独立 `uploads/{slug}/` 图片目录
- **编辑口令**：每站独立口令，换设备时输入口令即可恢复编辑权

---

## 一、上传到服务器（宝塔面板）

### 1. 准备目录

项目里已备好 `server_file/` 目录，把**里面的内容**全部上传到站点根目录（例如 `/www/wwwroot/christmas.scvn.cn/`），上传后根目录应直接看到：

```
add.php  api.php  db.php  upload.php  unlock.php  index.php  style.css
index.html  favicon.png
assets/  audio/  fonts/  mediapipe/
data/  uploads/
```

注意：是上传 `server_file` 里面的内容，不要把 `server_file` 这个文件夹整个套进去。

### 2. PHP 环境

- PHP 版本：**8.2**
- 必需扩展：`pdo_sqlite`、`mbstring`（宝塔默认已带）；`fileinfo` 不需要，上传校验已用文件头识别实现

### 3. 目录权限

把 `data/` 和 `uploads/` 两个目录权限设为 **755**，属主设为 **www**（PHP 需要写 SQLite 数据库和上传文件）。

### 4. nginx 伪静态

站点 → 设置 → 伪静态，先清空再粘贴：

```nginx
if ($uri ~ "/data/") { return 403; }
if (!-e $request_filename) {
    rewrite "^/([A-Za-z0-9]{5})/?$" /index.html last;
}
```

保存前点「测试」，显示配置检测成功再提交。这段的作用是：把 `/abc12` 这类 5 位地址交给前端单页，`/assets/xxx` 等静态文件仍直接命中真实文件，`/data/` 禁止外部下载。

---

## 二、使用说明

### 建站

1. 浏览器打开 `https://你的域名/add.php`
2. 填称呼，祝福语可选，点「生成我的圣诞树」
3. 自动跳转到 `/{5位字符串}`，这就是你的专属页面

### 编辑自己的树

创建页面时，浏览器会自动保存编辑凭证（cookie）。在同一浏览器里打开自己的页面，就能直接：

- 点左上「定制祝福」改称呼和祝福语
- 点「回忆相册」上传/删除照片
- 点「圣诞布置」调粒子、颜色、模式
- 设置里上传背景音乐

改完自动保存到服务器，刷新页面内容还在。

### 换设备继续编辑

换电脑或手机后打开自己的地址，页面底部会出现「输入编辑口令」——输入创建时生成的口令即可恢复编辑权。口令在页面底部的站点栏里可以查看（创建者的浏览器上显示）。

### 分享给别人

把你的 5 位地址发给别人，对方打开后只能浏览，不能修改你的内容——所有人共用这一份数据，但谁都改不了，除非持有你的编辑口令。

---

## 三、本地开发（可选）

需要 Node.js 18+ 与 PHP 8.2。

```bash
npm install
npm run dev          # Vite 开发服务，默认 5173
```

另开一个终端启动 PHP 服务（仓库自带 `router.php` 处理路由）：

```bash
php -S 127.0.0.1:8000 router.php
```

Vite 已配置代理，`/api.php`、`/upload.php`、`/add.php`、`/uploads` 等请求会自动转发到 8000 端口，本地即可完整读写数据。

生产构建：

```bash
npm run build        # 生成 dist/
```

构建产物在 `dist/`，`server_file/` 里已经放了一份构建好的版本，改完前端记得重新构建并同步到 `server_file/`。

---

## 四、文件说明

| 文件 | 作用 |
|---|---|
| `add.php` | 发布页，创建站点并跳转到 `/{slug}` |
| `view.php` | （旧版预留）早期表单展示页，当前架构不使用 |
| `save.php` | （旧版预留）早期表单保存页，当前架构不使用 |
| `api.php` | 站点数据读写 API（GET 读取 / POST 保存） |
| `upload.php` | 图片、音乐上传与删除 |
| `unlock.php` | 编辑口令解锁接口 |
| `db.php` | PDO SQLite 连接、建表、slug/token 生成、权限判断 |
| `index.php` | 生产入口，输出前端单页（nginx 伪静态备用） |
| `index.html` | 根目录模板（Vite 源码模板，生产以 dist 平铺版为准） |
| `router.php` | 本地开发路由 |
| `src/` | React + Three.js 前端源码 |
| `dist/` | 前端构建产物 |
| `server_file/` | 服务器部署包（dist 已平铺到根、含空数据目录） |
| `data/` | SQLite 数据库目录（运行时自动建 `site.sqlite`） |
| `uploads/` | 各站点图片与音乐目录，按 slug 分子目录 |

---

## 技术栈

React 19 · Three.js r181 · Vite 6 · PHP 8.2 · SQLite (PDO) · MediaPipe Hands · Web Audio API

---

诛冬API交流群 QQ群：534440158
