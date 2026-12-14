# RS Digital Vault

A lightweight, self-hosted **Social & Dev Account Backup Hub** built with **PHP (PDO)**, **MySQL**, and **Tailwind CSS**, featuring a 50% transparent Liquid Glass UI, independent 14-color themes for User and Admin panels, iOS floating mobile dock, duplicate link detector, bulk multi-select actions, and multi-format export (`PDF`, `HTML`, `CSV`, `JSON`, `TXT`, and `.SQL`).

## Features
- **Public Read-Only User Panel (`index.php`):** Fast search, custom liquid glass category filter, one-tap copy, and a progress-tracked Account Recovery Checklist.
- **Protected Admin Panel (`admin/`):** Session-based authentication, Add/Edit/Delete, Pin/Unpin, Public/Private visibility toggle, Duplicate Detector, and Bulk Multi-Select operations.
- **Import & Multi-Format Export:** Restore/import via `.json`, Google Takeout `.csv`, or bulk paste; export full or category-wise backups in `PDF`, `HTML`, `CSV`, `JSON`, `TXT`, or `.SQL`.
- **Independent Theme Engine:** 14 accent color themes + Light/Dark mode saved separately for User and Admin panels.

## Setup
1. Import `database/digital_vault_final.sql` into MySQL.
2. Update database credentials in `config/db.php`.
3. Default Admin login: `rohit` / `password` (change immediately via `admin/settings.php`).
