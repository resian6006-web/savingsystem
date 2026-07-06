# Otimong Savings

Local chama savings system with:

- Superadmin login and dashboard
- Superadmin creation of group admins
- Group admin dashboards scoped to one group
- Members, contributions, loans, meetings, fines, and per-person reports
- Edit and delete actions for group records
- Superadmin password change
- Superadmin loan approval and rejection
- Local JavaScript file storage

## Setup

1. Start the PHP server on port `8080`:

```bash
php -S 127.0.0.1:8080
```

2. Open:

```text
http://127.0.0.1:8080
```

3. Use the signup page once to create the first superadmin. After that, group admins are created from the superadmin dashboard.

## Data Storage

The app stores records in:

```text
storage/otimong-data.js
```

No MySQL or MariaDB database is needed. If `storage/otimong-data.json` already exists, the app imports it into the JavaScript store automatically.
