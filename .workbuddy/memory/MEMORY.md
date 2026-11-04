# QingFrame 框架级长期约定

> 本文件是 QingFrame 框架（含框架自身、以及所有在 QingFrame 下开发的应用 Addon / 微服务 MicroService）的**统一开发约定**。
> 所有此类开发任务必须严格遵守，优先级高于任何单次任务的口头描述。

## Blade 视图与模板迁移（高频踩坑）

### 1. Blade 指令必须与相邻文本用空格/换行隔开（硬性规则）

- `@if` / `@else` / `@elseif` / `@endif` / `@foreach` / `@endforeach` 等指令，**前后必须与相邻文本用空格或换行隔开**，禁止紧贴字母、数字。
- **禁止**把指令内联在 HTML 属性值内部，例如：

  ```blade
  {{-- 错误：@if 与字母粘连、内联在 class 属性里，指令无法被识别 --}}
  <a class="tab-item@if($cond) active@endif" href="...">

  {{-- 错误：@else 前面紧贴字母 --}}
  @if($isIos)iOS@else Android@endif
  ```

  错误后果：Blade 指令匹配要求「非单词边界」，粘连会导致 `@if` / `@endif` 不被识别，
  报 `unexpected end of file, expecting elseif (T_ELSEIF) or else (T_ELSE) or endif (T_ENDIF)`。

- 属性值内的条件输出，一律改用三元表达式：

  ```blade
  <a class="tab-item{{ $cond ? ' active' : '' }}" href="...">
  <span>{{ $isIos ? 'iOS' : 'Android' }}</span>
  ```

### 2. 迁移旧模板（Smarty/Twig/原生 PHP）禁止正则脚本机械替换

- 旧引擎的 `{if ...}...{/if}` 允许内联在属性里，但 Blade 不允许。机械地把 `{if}`→`@if`、`{/if}`→`@endif` 会埋下上面的粘连隐患。
- **必须逐块语义迁移**，人工审视每一处 `@if` / `@foreach` 的合法性。
- 迁移后**必须用 `BladeCompiler::compileString()` 实际编译验证**，不能只做 `@if` 数量 == `@endif` 数量这类表面配对检查。

### 3. CSS 内的 at-rule 需转义

- 内联 `<style>` 里的 `@media` / `@font-face` / `@keyframes` / `@-webkit-keyframes` 会被 Blade 误判为指令，须写成 `@@media`、`@@font-face` 等（`@@` 编译后输出字面 `@`）。

### 4. 静态资源引用

- 禁用 `MODULE_URL` 硬编码，改用 `whotalk_asset()` / `whotalk_pluginAsset($id, $path)` 等框架辅助函数。

## 其他通用约定

- 改动代码后自动 commit + push（用户明确要求，2026-10-27）。
- 文档有时间性，以实机/实测为准，勿把历史「待办/待建」当成当前状态。
- 迁移旧结构到 QingFrame 时，遵循 `qingframe-dev` 技能的 `migration-and-agent-rules.md` 完整规范。
