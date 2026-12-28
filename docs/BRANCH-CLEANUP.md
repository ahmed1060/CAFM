# Branches that are not needed any more

Made on 28 Dec 2026 for Moez. **The first list was deleted the same day, on Moez's word; the second waits for PR 182.** Each branch was checked with git, not by its name: its last commit is inside the branch named beside it, so deleting it loses no code. The pull requests, their comments and the signatures stay on GitHub.

## Stay

| Branch | Why |
|---|---|
| `main` | The code as received, and the workflows' "Run workflow" menu, until the change-over (`docs/v2/BRANCHING.md`) |
| `v2` | Phase 1; what the development server runs |
| `v7-industrial` | The industrial line |
| `claude/v7-complete` | The complete version, PR 182. Goes after it is merged |
| `claude/v2-app-assign-close` | PR 186, merged on 28 Dec. Can go |
| `claude/v2-send-back-permission` | PR 188, merged on 28 Dec. Can go |
| `claude/v2-work-split` | This pull request. Goes after it is merged |

## 1. Deleted on 28 Dec 2026: 84 branches, all merged

| Branch | Pull request | Its code is in | Last commit |
|---|---|---|---|
| `claude/change-password-success` | [106](https://github.com/ahmed1060/CAFM/pull/106) | `v2`, `v7-industrial` | `be7e7d27` |
| `claude/incident-type-from-mobile` | [107](https://github.com/ahmed1060/CAFM/pull/107) | `v2`, `v7-industrial` | `8292646c` |
| `claude/mobile-branch-menu` | [153](https://github.com/ahmed1060/CAFM/pull/153) | `v2`, `v7-industrial` | `8d2a6a93` |
| `claude/mobile-branch-menu-v2` | [151](https://github.com/ahmed1060/CAFM/pull/151) | `v2`, `v7-industrial` | `138ee20d` |
| `claude/mobile-branch-menu-v7` | [152](https://github.com/ahmed1060/CAFM/pull/152) | `v7-industrial` | `5bff0bd7` |
| `claude/mobile-build-workflow` | [146](https://github.com/ahmed1060/CAFM/pull/146) | `v2`, `v7-industrial` | `d16698d5` |
| `claude/mobile-choose-branch` | [149](https://github.com/ahmed1060/CAFM/pull/149) | `v2`, `v7-industrial` | `f9d7c015` |
| `claude/mobile-ios-workflow` | [148](https://github.com/ahmed1060/CAFM/pull/148) | `v2`, `v7-industrial` | `f5245116` |
| `claude/parts-catalog` | — | `v7-industrial` | `12cdaa80` |
| `claude/parts-fixes` | — | `v7-industrial` | `cfa33e83` |
| `claude/parts-mobile` | — | `v7-industrial` | `e22a284b` |
| `claude/parts-web` | — | `v7-industrial` | `58f08e84` |
| `claude/phase1-status-update` | [108](https://github.com/ahmed1060/CAFM/pull/108) | `v2`, `v7-industrial` | `8bd06465` |
| `claude/v2-app-new-request` | [180](https://github.com/ahmed1060/CAFM/pull/180) | `v2` | `e8aae3ac` |
| `claude/v2-arabic-status-badge` | [157](https://github.com/ahmed1060/CAFM/pull/157) | `v2`, `v7-industrial` | `fef8bbc2` |
| `claude/v2-archived-by-name` | [159](https://github.com/ahmed1060/CAFM/pull/159) | `v2`, `v7-industrial` | `21e3f8af` |
| `claude/v2-audit-closure` | [92](https://github.com/ahmed1060/CAFM/pull/92) | `v2`, `v7-industrial` | `dac9990a` |
| `claude/v2-branch-rules` | [181](https://github.com/ahmed1060/CAFM/pull/181) | `v2` | `d81c2c70` |
| `claude/v2-client-incident-later` | [176](https://github.com/ahmed1060/CAFM/pull/176) | `v2` | `6e857812` |
| `claude/v2-company-settings` | [143](https://github.com/ahmed1060/CAFM/pull/143) | `v2`, `v7-industrial` | `6f0c95aa` |
| `claude/v2-corrective-department-reassign` | [97](https://github.com/ahmed1060/CAFM/pull/97) | `v2`, `v7-industrial` | `77f75f51` |
| `claude/v2-departments-scope` | [161](https://github.com/ahmed1060/CAFM/pull/161) | `v2`, `v7-industrial` | `b895eff3` |
| `claude/v2-dev-results-27dec` | [147](https://github.com/ahmed1060/CAFM/pull/147) | `v2`, `v7-industrial` | `0382fabb` |
| `claude/v2-dev-results-27dec-2` | [156](https://github.com/ahmed1060/CAFM/pull/156) | `v2`, `v7-industrial` | `df1f0392` |
| `claude/v2-es-toolkit-advisory` | [110](https://github.com/ahmed1060/CAFM/pull/110) | `v2`, `v7-industrial` | `8df42540` |
| `claude/v2-into-v7-25dec` | [116](https://github.com/ahmed1060/CAFM/pull/116) | `v7-industrial` | `775bd4ef` |
| `claude/v2-live-upgrade-fixes` | [117](https://github.com/ahmed1060/CAFM/pull/117) | `v2`, `v7-industrial` | `26175f06` |
| `claude/v2-log-27dec` | [164](https://github.com/ahmed1060/CAFM/pull/164) | `v2` | `611e5117` |
| `claude/v2-log-28dec` | [168](https://github.com/ahmed1060/CAFM/pull/168) | `v2` | `1c26e56e` |
| `claude/v2-log-card` | [185](https://github.com/ahmed1060/CAFM/pull/185) | `v2` | `9233a30c` |
| `claude/v2-log-maintenance` | [175](https://github.com/ahmed1060/CAFM/pull/175) | `v2` | `2e9b080a` |
| `claude/v2-maintenance-page` | [169](https://github.com/ahmed1060/CAFM/pull/169) | `v2` | `53353dec` |
| `claude/v2-mobile-dashboard-pending` | [104](https://github.com/ahmed1060/CAFM/pull/104) | `v2`, `v7-industrial` | `c1a5a24c` |
| `claude/v2-mobile-fixes` | [102](https://github.com/ahmed1060/CAFM/pull/102) | `v2`, `v7-industrial` | `ea6d00ce` |
| `claude/v2-own-data-only` | [154](https://github.com/ahmed1060/CAFM/pull/154) | `v2`, `v7-industrial` | `5aa0fb90` |
| `claude/v2-phone-findings` | [160](https://github.com/ahmed1060/CAFM/pull/160) | `v2`, `v7-industrial` | `5bdc624e` |
| `claude/v2-ppm-due-days` | [93](https://github.com/ahmed1060/CAFM/pull/93) | `v2`, `v7-industrial` | `70a0a2e0` |
| `claude/v2-ppm-hold` | [95](https://github.com/ahmed1060/CAFM/pull/95) | `v2`, `v7-industrial` | `4b1c153d` |
| `claude/v2-project-steps` | [118](https://github.com/ahmed1060/CAFM/pull/118) | `v2`, `v7-industrial` | `096ff0ed` |
| `claude/v2-reset-password-page` | [155](https://github.com/ahmed1060/CAFM/pull/155) | `v2`, `v7-industrial` | `cdc94f7a` |
| `claude/v2-scheduler-selinux` | [96](https://github.com/ahmed1060/CAFM/pull/96) | `v2`, `v7-industrial` | `b707a720` |
| `claude/v2-seeders-notifications` | [101](https://github.com/ahmed1060/CAFM/pull/101) | `v2`, `v7-industrial` | `6988904c` |
| `claude/v2-settings-redesign` | [162](https://github.com/ahmed1060/CAFM/pull/162) | `v2`, `v7-industrial` | `8f069543` |
| `claude/v2-signoff-0` | [172](https://github.com/ahmed1060/CAFM/pull/172) | `v2` | `3f98a887` |
| `claude/v2-signoff-1` | [177](https://github.com/ahmed1060/CAFM/pull/177) | `v2` | `bfdd8197` |
| `claude/v2-signoff-2` | [183](https://github.com/ahmed1060/CAFM/pull/183) | `v2` | `065d866f` |
| `claude/v2-signoff-3` | [173](https://github.com/ahmed1060/CAFM/pull/173) | `v2` | `acbb8bbc` |
| `claude/v2-signoff-4` | [178](https://github.com/ahmed1060/CAFM/pull/178) | `v2` | `92e0f469` |
| `claude/v2-signoff-5` | [174](https://github.com/ahmed1060/CAFM/pull/174) | `v2` | `ae05e8ca` |
| `claude/v2-signoff-6` | [179](https://github.com/ahmed1060/CAFM/pull/179) | `v2` | `99a3e220` |
| `claude/v2-signoff-7` | [184](https://github.com/ahmed1060/CAFM/pull/184) | `v2` | `f24c40e3` |
| `claude/v2-signoff-rule-vps` | [158](https://github.com/ahmed1060/CAFM/pull/158) | `v2`, `v7-industrial` | `b63be7aa` |
| `claude/v2-signoff-status` | [111](https://github.com/ahmed1060/CAFM/pull/111) | `v2`, `v7-industrial` | `288e05da` |
| `claude/v2-single-choice-selects` | [98](https://github.com/ahmed1060/CAFM/pull/98) | `v2`, `v7-industrial` | `f41be2b0` |
| `claude/v2-site-asset-categories` | [99](https://github.com/ahmed1060/CAFM/pull/99) | `v2`, `v7-industrial` | `cca7eb86` |
| `claude/v2-stage-signers` | [145](https://github.com/ahmed1060/CAFM/pull/145) | `v2`, `v7-industrial` | `610638b4` |
| `claude/v2-unavailable-technician` | [100](https://github.com/ahmed1060/CAFM/pull/100) | `v2`, `v7-industrial` | `9f652406` |
| `claude/v2-upgrade-rehearsal` | [103](https://github.com/ahmed1060/CAFM/pull/103) | `v2`, `v7-industrial` | `3b8263ea` |
| `claude/v2-web-checks` | [121](https://github.com/ahmed1060/CAFM/pull/121) | `v2`, `v7-industrial` | `754ecea9` |
| `claude/v2-web-fixes` | [91](https://github.com/ahmed1060/CAFM/pull/91) | `v2`, `v7-industrial` | `4537efd7` |
| `claude/v7-api-standards` | [133](https://github.com/ahmed1060/CAFM/pull/133) | `v7-industrial` | `76a6319a` |
| `claude/v7-arabic-digits` | [132](https://github.com/ahmed1060/CAFM/pull/132) | `v7-industrial` | `e6a157c9` |
| `claude/v7-audit-closure` | [94](https://github.com/ahmed1060/CAFM/pull/94) | `v7-industrial` | `5cf4ca36` |
| `claude/v7-bring-v2-27dec` | [163](https://github.com/ahmed1060/CAFM/pull/163) | `v7-industrial` | `55046d9f` |
| `claude/v7-changes-since-handover` | [135](https://github.com/ahmed1060/CAFM/pull/135) | `v7-industrial` | `057d17c4` |
| `claude/v7-checklists-permits` | [114](https://github.com/ahmed1060/CAFM/pull/114) | `v7-industrial` | `fc9b98a9` |
| `claude/v7-enums-from-api` | [115](https://github.com/ahmed1060/CAFM/pull/115) | `v7-industrial` | `6126d3fa` |
| `claude/v7-four-items-status` | [119](https://github.com/ahmed1060/CAFM/pull/119) | `v7-industrial` | `a034ed71` |
| `claude/v7-import-fallback-login` | [125](https://github.com/ahmed1060/CAFM/pull/125) | `v7-industrial` | `2aa50e0b` |
| `claude/v7-incident-types-links` | [113](https://github.com/ahmed1060/CAFM/pull/113) | `v7-industrial` | `c256f0a3` |
| `claude/v7-login-photo` | [127](https://github.com/ahmed1060/CAFM/pull/127) | `v7-industrial` | `2e66805b` |
| `claude/v7-missing-record` | [167](https://github.com/ahmed1060/CAFM/pull/167) | `v7-industrial` | `d3f184c7` |
| `claude/v7-mobile-machine-meter` | [112](https://github.com/ahmed1060/CAFM/pull/112) | `v7-industrial` | `9a3658e9` |
| `claude/v7-otp-ltr` | [128](https://github.com/ahmed1060/CAFM/pull/128) | `v7-industrial` | `a5a3dc87` |
| `claude/v7-phase2-rest` | [120](https://github.com/ahmed1060/CAFM/pull/120) | `v7-industrial` | `60943e95` |
| `claude/v7-pilot-seamer` | [129](https://github.com/ahmed1060/CAFM/pull/129) | `v7-industrial` | `b2a00857` |
| `claude/v7-ppm-due-days` | — | `v7-industrial` | `e775d98f` |
| `claude/v7-shared-tables-decided` | [130](https://github.com/ahmed1060/CAFM/pull/130) | `v7-industrial` | `add65673` |
| `claude/v7-signin-claims` | [126](https://github.com/ahmed1060/CAFM/pull/126) | `v7-industrial` | `db3de103` |
| `claude/v7-status-update` | [109](https://github.com/ahmed1060/CAFM/pull/109) | `v7-industrial` | `70264637` |
| `claude/v7-trial-merge` | [105](https://github.com/ahmed1060/CAFM/pull/105) | `v7-industrial` | `20615b82` |
| `claude/v7-warehouse-design` | [124](https://github.com/ahmed1060/CAFM/pull/124) | `v7-industrial` | `92645099` |
| `claude/v7-web-accessibility` | [123](https://github.com/ahmed1060/CAFM/pull/123) | `v7-industrial` | `c9419fe7` |
| `claude/v7-web-translation` | [122](https://github.com/ahmed1060/CAFM/pull/122) | `v7-industrial` | `63c813f3` |

The 5 without a pull request were merged by hand.

## 2. Can go after PR 182 is merged: 15 branches

Their pull requests are still open, but all their code is already inside `claude/v7-complete`. Once [PR 182](https://github.com/ahmed1060/CAFM/pull/182) is merged, close them with a line that names it, then delete the branches. **Not before:** each one is the way to read its change alone.

| Branch | Pull request | Last commit |
|---|---|---|
| `claude/v7-api-replies` | [136](https://github.com/ahmed1060/CAFM/pull/136) | `e1156504` |
| `claude/v7-app-arabic` | [165](https://github.com/ahmed1060/CAFM/pull/165) | `ebee260d` |
| `claude/v7-app-new-request` | [170](https://github.com/ahmed1060/CAFM/pull/170) | `1c8d0066` |
| `claude/v7-incidents-every-role` | [150](https://github.com/ahmed1060/CAFM/pull/150) | `8f4c1832` |
| `claude/v7-laravel-12` | [131](https://github.com/ahmed1060/CAFM/pull/131) | `cdd9c9e0` |
| `claude/v7-laravel-13` | [134](https://github.com/ahmed1060/CAFM/pull/134) | `fbdb8ff8` |
| `claude/v7-mobile-fixes` | [144](https://github.com/ahmed1060/CAFM/pull/144) | `3c3bc03e` |
| `claude/v7-permission-help` | [141](https://github.com/ahmed1060/CAFM/pull/141) | `f91f45be` |
| `claude/v7-platform-access` | [171](https://github.com/ahmed1060/CAFM/pull/171) | `81f0654f` |
| `claude/v7-server-messages-arabic` | [166](https://github.com/ahmed1060/CAFM/pull/166) | `d29e394d` |
| `claude/v7-split-permissions` | [142](https://github.com/ahmed1060/CAFM/pull/142) | `dbd8dc4c` |
| `claude/v7-ui-check` | [140](https://github.com/ahmed1060/CAFM/pull/140) | `6a8b5c83` |
| `claude/v7-warehouse-keeper` | [138](https://github.com/ahmed1060/CAFM/pull/138) | `c9e8fcc1` |
| `claude/v7-warehouse-reorder` | [139](https://github.com/ahmed1060/CAFM/pull/139) | `aa57b90b` |
| `claude/v7-warehouse-stock` | [137](https://github.com/ahmed1060/CAFM/pull/137) | `714e475f` |

## How to delete, and how to get one back

- **Who:** Moez says yes, then Claude deletes the list in one go. The check above is run again just before, and a branch that got a new commit since is left alone.
- **From now on:** Arafa turns on "Automatically delete head branches" (Settings, General), so a merged branch goes by itself (A4 in `docs/WORK-SPLIT.md`).
- **To get one back:** press "Restore branch" at the bottom of its pull request, or `git push origin <last commit>:refs/heads/<branch>`.
