# FLAME Database Backup & Restore Guide

## Create a Backup (MySQL Dump)
Run from the project root (`c:\FLAME`) while Docker is running:

```powershell
New-Item -ItemType Directory -Force -Path backups | Out-Null
docker compose exec -T db mysqldump -uflame_user -pflame_secret --single-transaction flame > "backups\flame-$(Get-Date -Format 'yyyyMMdd-HHmmss').sql"
```

## Restore from Backup
```powershell
Get-Content "backups\flame-YYYYMMDD-HHMMSS.sql" -Raw | docker compose exec -T db mysql -uflame_user -pflame_secret flame
```

> **Security note:** Never commit `.sql` backup files containing real brigade or personnel data to Git.
