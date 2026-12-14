# 登入還原與連線失敗｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

驗證回傳 401 才清除失效憑證，暫時故障保留憑證並阻擋受保護內容。

2026-12-14 需求方授權採建議方案。驗證暫時失敗保留憑證，在原頁重試，僅 401 清除失效憑證。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　fetchUser 捕捉所有錯誤後清除 token。main 與路由守衛都呼叫 fetchUser，Axios 沒有指定 timeout。

2026-12-14 核對 `2b74c42`。重驗位置為 [auth.js:84](../../house-frontend/src/stores/auth.js#L84)、[main.js:42](../../house-frontend/src/main.js#L42)、[index.js:152](../../house-frontend/src/router/index.js#L152)、[api.js:3](../../house-frontend/src/api.js#L3)。

## 4. 待決問題

Q-001　連線失敗時原頁重試或轉到專用錯誤頁？ 已答 2026-12-14 → R-001。
