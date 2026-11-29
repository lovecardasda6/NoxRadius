# Prompt record — 2026-11-29_145123 — Database sanitation and demo data

## User request

> can you clean the database and any save/backup database, make the project clean of personal records but retain the admin login and informatoin. and input dummy info

The user then added:

> i will deploying it to github and public

## Confirmed scope

- Retain only administrator account id 1 (`admin`) and its profile fields.
- Reset the retained admin password hash to a documented demo hash because the
  repository will be public.
- Clean the live MySQL database `noxradius` and every saved/backup `.sql` file in
  the project, including files under `database/`.
- Populate a small, realistic, fictional demo dataset.
- Sanitize non-database personal data too: uploads/documents and free-text logs.
- Leave `.env` unchanged as explicitly requested by the user.

## Safety confirmation

The destructive database operation was only performed after the user selected the
recommended options for admin retention, cleanup scope, dummy-data volume, and
non-database sanitation, and after confirming the public GitHub destination.
