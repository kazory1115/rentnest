# 房源列表與詳細資料｜共用邊界 1.0

## 1. 目的
首頁和後台共用房源查詢，精簡回應前需要盤點所有讀取欄位。

## 2. 現況
[程式證據](decision_log.md) F-001。

## 3. 分工與接入提案
PropertyQueryService 接收驗證後條件，PropertyRepository 選取關聯，Resource 只序列化已載入欄位。首頁與分類頁共用卡片投影，管理頁獨立驗證。

## 4. 輸入與輸出
依 [契約](contract.md) §3 與 R-001（推論，待確認 Q-001）。

## 5. 最小接入
拆列表與詳情 Resource 及 eager load，逐一比對首頁、列表、後台、詳情。

## 6. 相容性
- CI-1　分頁 data、current_page、last_page、total、per_page 與結果順序可被原使用端讀取。

## 7. 完成條件
- D-1　回應縮小且查詢數不隨每頁筆數線性增加，附前後量測與契約測試。
