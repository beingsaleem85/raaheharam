-- Marvelous Travel Services — Supabase schema (Phase 7)
--
-- Run once in the Supabase SQL editor. Table names match config/config.example.php
-- (supabase.tables.*). The PHP backend uses the SECRET key, which bypasses row level
-- security. RLS is therefore enabled with NO policies, so the public anon key can read
-- or write nothing. Never expose the secret key in browser JavaScript.

create extension if not exists pgcrypto;

-- ---------------------------------------------------------------------------
-- Umrah Package Lucky Draw entries
-- ---------------------------------------------------------------------------
create table if not exists public.lucky_draw_entries (
  id                 uuid primary key default gen_random_uuid(),
  entry_code         text not null unique,            -- UPLD-<YEAR>-<6 digits>
  full_name          text not null,
  phone              text not null,
  email              text not null,
  cnic_or_passport   text not null,
  mailing_address    text not null,
  status             text not null default 'pending', -- pending | verified | rejected
  email_sent         boolean not null default false,  -- false means the admin email failed
  -- Duplicate detection. Duplicates are allowed (policy 'warn') and flagged for the admin team.
  possible_duplicate boolean not null default false,
  duplicate_of       text not null default '',        -- comma-separated earlier entry codes
  ip_address         inet,
  user_agent         text,
  created_at         timestamptz not null default now()
);

-- Indexes for the duplicate lookup (CNIC and phone/email).
create index if not exists lucky_draw_entries_cnic_idx  on public.lucky_draw_entries (cnic_or_passport);
create index if not exists lucky_draw_entries_phone_idx on public.lucky_draw_entries (phone);
create index if not exists lucky_draw_entries_email_idx on public.lucky_draw_entries (email);
create index if not exists lucky_draw_entries_created_idx on public.lucky_draw_entries (created_at desc);

-- Screenshots are never stored: they are emailed and then deleted on the server.
-- There is intentionally no column for them.

-- ---------------------------------------------------------------------------
-- Contact form messages
-- ---------------------------------------------------------------------------
create table if not exists public.contact_messages (
  id          uuid primary key default gen_random_uuid(),
  full_name   text not null,
  email       text not null,
  phone       text not null default '',
  subject     text not null default '',
  service     text not null default '',
  message     text not null,
  status      text not null default 'unread',         -- unread | read | replied
  ip_address  inet,
  user_agent  text,
  created_at  timestamptz not null default now()
);

create index if not exists contact_messages_created_idx on public.contact_messages (created_at desc);

-- ---------------------------------------------------------------------------
-- Row level security: on, with no policies. Only the secret key (server) can access.
-- ---------------------------------------------------------------------------
alter table public.lucky_draw_entries enable row level security;
alter table public.contact_messages   enable row level security;

-- ---------------------------------------------------------------------------
-- Admin users (editor login). Created by tools/create-admin.php run locally with
-- the Supabase keys set. Passwords are stored as bcrypt hashes only.
-- ---------------------------------------------------------------------------
create table if not exists public.admin_users (
  id            uuid primary key default gen_random_uuid(),
  username      text not null unique,
  email         text not null default '',
  password_hash text not null,
  role          text not null default 'super_admin',
  created_at    timestamptz not null default now(),
  updated_at    timestamptz
);

alter table public.admin_users enable row level security;

-- Optional: a verification query after running the script
-- select table_name from information_schema.tables where table_schema = 'public'
--   and table_name in ('lucky_draw_entries', 'contact_messages', 'admin_users');
