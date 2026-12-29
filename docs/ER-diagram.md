# ER Diagram
(GitHub, VS Code Mermaid preview හෝ mermaid.live වල බලන්න)

```mermaid
erDiagram
  regional_branches ||--o{ districts : covers
  regional_branches ||--|| regional_users : "one account"
  districts ||--o{ ds_divisions : has
  ds_divisions ||--o{ gn_divisions : has
  gn_divisions ||--o{ land_records : has
  regional_branches ||--o{ land_records : manages
  public_users ||--o{ objections : submits
  land_records ||--o{ objections : receives
  public_users ||--o{ complaints : submits
  ds_divisions ||--o{ complaints : receives
  land_records |o--o{ complaints : "optional"
  regional_branches ||--o{ objections : reviews
  regional_branches ||--o{ complaints : reviews
  objections |o--o{ attachments : has
  complaints |o--o{ attachments : has
  regional_users ||--o{ status_history : makes
  regional_users |o--o{ activity_logs : creates
  regional_users |o--o{ excel_uploads : imports
  public_users |o--o{ excel_uploads : uploads
```
`status_history.case_type + case_id` මගින් objection හෝ complaint එකකට සම්බන්ධ වේ.
