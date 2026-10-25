#!/usr/bin/env python3
"""
Test Admin Provisioning Routes A & B
Route A: make-admin-file.php -> make-deploy-package.php --with-admin
Route B: Native Option A deployed layout -> tools/create-admin.php

Both executed entirely in temp directories to keep workspace clean.
"""

import os
import sys
import tempfile
import shutil
import subprocess
import zipfile
import json
import time
import re
import urllib.request
import urllib.parse
import http.cookiejar
import socket

sys.stdout.reconfigure(encoding='utf-8')
php_bin = r"D:\xamp\php\php.exe"
workspace = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))

def get_free_port():
    s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
    s.close()
    return port

def run_cmd(cmd, cwd=None):
    res = subprocess.run(cmd, cwd=cwd or workspace, capture_output=True, text=True)
    return res.returncode, res.stdout, res.stderr

print("=== Starting Admin Provisioning Routes Test ===")
# Overall timeout limit: 300 seconds (5 minutes)
start_overall_time = time.time()
MAX_SUITE_SECONDS = 300


# --- ROUTE A TEST ---
print("\n--- Testing Route A (make-admin-file -> deploy package --with-admin) ---")
temp_dir_a = tempfile.mkdtemp(prefix="mts_test_route_a_")
try:
    admin_json_path = os.path.join(temp_dir_a, "custom_admin.json")
    deploy_zip_path = os.path.join(temp_dir_a, "route_a_deploy.zip")
    unzip_dir = os.path.join(temp_dir_a, "unzipped")

    # 1. make-admin-file.php
    code, out, err = run_cmd([
        php_bin,
        os.path.join(workspace, "tools", "make-admin-file.php"),
        "--username=route_a_ops",
        "--password=PassRouteA12345!",
        f"--output={admin_json_path}"
    ])
    if code != 0:
        print(f"FAILED make-admin-file.php: {err}")
        sys.exit(1)
    print("✓ make-admin-file.php generated admin file successfully.")

    with open(admin_json_path, 'r', encoding='utf-8') as f:
        data = json.load(f)
    assert len(data) == 1, "Expected exactly 1 admin user in custom admin json"
    assert data[0]["username"] == "route_a_ops", "Username mismatch"
    assert data[0]["password_hash"].startswith("$2y$"), "Hash should start with $2y$"
    print("✓ custom_admin.json has exactly 1 $2y$ hash.")

    # 2. make-deploy-package.php --with-admin
    code, out, err = run_cmd([
        php_bin,
        os.path.join(workspace, "tools", "make-deploy-package.php"),
        "--with-admin",
        "--confirm",
        f"--admin-file={admin_json_path}",
        f"--output={deploy_zip_path}"
    ])
    if code != 0:
        print(f"FAILED make-deploy-package.php: {err}\n{out}")
        sys.exit(1)
    print("✓ make-deploy-package.php produced zip with custom admin.")

    # 3. Unzip and verify contents
    with zipfile.ZipFile(deploy_zip_path, 'r') as zf:
        zf.extractall(unzip_dir)

    packaged_admin_file = os.path.join(unzip_dir, "storage", "data", "admin_users.json")
    with open(packaged_admin_file, 'r', encoding='utf-8') as f:
        pkg_data = json.load(f)
    assert len(pkg_data) == 1, "Packaged admin_users.json must contain 1 user"
    assert pkg_data[0]["username"] == "route_a_ops"
    print("✓ Unzipped package contains exactly 1 user in storage/data/admin_users.json.")

    # Check no other hashes leaked
    contact_file = os.path.join(unzip_dir, "storage", "data", "contact_messages.json")
    with open(contact_file, 'r', encoding='utf-8') as f:
        assert f.read().strip() == "[]", "contact_messages.json must be []"
    print("✓ Other data stores are empty [].")

    # 4. Start PHP server on unzipped public_html and test login
    doc_root = os.path.join(unzip_dir, "public_html")
    port = get_free_port()
    server_proc = subprocess.Popen(
        [php_bin, "-S", f"127.0.0.1:{port}", "-t", doc_root],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL
    )
    time.sleep(1) # wait for server to bind

    try:
        cj = http.cookiejar.CookieJar()
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
        
        # 4a. Fetch login page to get CSRF token and session cookie
        login_page_url = f"http://127.0.0.1:{port}/admin-editor/index.php"
        with opener.open(login_page_url, timeout=60) as resp:
            html = resp.read().decode('utf-8')
        
        csrf_match = re.search(r'name=["\']csrf_token["\']\s+value=["\']([^"\']+)["\']', html)
        assert csrf_match, "Failed to extract CSRF token from login page"
        csrf_token = csrf_match.group(1)

        login_api_url = f"http://127.0.0.1:{port}/api/editor-login.php"
        
        # 4b. Test wrong password
        post_data = urllib.parse.urlencode({
            "csrf_token": csrf_token,
            "username": "route_a_ops",
            "password": "WrongPassword!"
        }).encode('utf-8')
        req = urllib.request.Request(login_api_url, data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
        try:
            with opener.open(req, timeout=60) as resp:
                resp_data = json.loads(resp.read().decode('utf-8'))
                assert resp_data.get("success") is False, "Login with wrong password should fail"
        except urllib.error.HTTPError as e:
            resp_data = json.loads(e.read().decode('utf-8'))
            assert resp_data.get("success") is False
        print("✓ Login rejected invalid credentials.")

        # 4c. Test right password (refresh CSRF token from login page)
        with opener.open(login_page_url, timeout=60) as resp:
            html = resp.read().decode('utf-8')
        csrf_match = re.search(r'name=["\']csrf_token["\']\s+value=["\']([^"\']+)["\']', html)
        csrf_token = csrf_match.group(1)

        post_data = urllib.parse.urlencode({
            "csrf_token": csrf_token,
            "username": "route_a_ops",
            "password": "PassRouteA12345!"
        }).encode('utf-8')
        req = urllib.request.Request(login_api_url, data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
        with opener.open(req, timeout=60) as resp:
            resp_data = json.loads(resp.read().decode('utf-8'))
            assert resp_data.get("success") is True, f"Login failed: {resp_data}"
            assert resp_data.get("redirect") == "/admin-editor/dashboard"
        print("✓ Login succeeded with valid Route A credentials.")
    finally:
        try:
            server_proc.terminate()
            server_proc.wait(timeout=5)
        except Exception:
            server_proc.kill()

    # Confirm workspace dist/prebuilt-admin-users.json does not exist
    assert not os.path.exists(os.path.join(workspace, "dist", "prebuilt-admin-users.json")), "Workspace must not have leaked prebuilt-admin-users.json"
    print("✓ Route A positive test passed completely.")

finally:
    shutil.rmtree(temp_dir_a, ignore_errors=True)


# --- ROUTE B TEST ---
print("\n--- Testing Route B (Option A server-side create-admin.php) ---")
temp_dir_b = tempfile.mkdtemp(prefix="mts_test_route_b_")
try:
    clean_zip_path = os.path.join(temp_dir_b, "clean_deploy.zip")
    unzip_dir_b = os.path.join(temp_dir_b, "unzipped")

    # 1. Build default clean zip
    code, out, err = run_cmd([
        php_bin,
        os.path.join(workspace, "tools", "make-deploy-package.php"),
        f"--output={clean_zip_path}"
    ])
    if code != 0:
        print(f"FAILED make-deploy-package.php default: {err}\n{out}")
        sys.exit(1)
    print("✓ Default clean zip built.")

    # 2. Extract into native Option A layout
    with zipfile.ZipFile(clean_zip_path, 'r') as zf:
        zf.extractall(unzip_dir_b)

    # Verify initial admin_users.json is []
    b_admin_file = os.path.join(unzip_dir_b, "storage", "data", "admin_users.json")
    with open(b_admin_file, 'r', encoding='utf-8') as f:
        assert f.read().strip() == "[]", "Default zip must have [] admin_users.json"
    print("✓ Default zip contains [] in storage/data/admin_users.json.")

    # 3. Test running create-admin.php from WRONG directory (should fail with clear instructions)
    code, out, err = run_cmd([
        php_bin,
        os.path.join(unzip_dir_b, "tools", "create-admin.php"),
        "--username=tester",
        "--email=test@example.com",
        "--password=ValidPass12345!"
    ], cwd=temp_dir_b) # cwd is wrong directory
    assert code != 0, "create-admin.php should fail when run from wrong directory"
    assert "Run this script from the project root" in out or "Run this script from the project root" in err, "Expected clear directory instruction error"
    print("✓ create-admin.php properly rejected execution from wrong directory.")

    # 4. Test running create-admin.php from CORRECT project root (unzip_dir_b)
    code, out, err = run_cmd([
        php_bin,
        os.path.join("tools", "create-admin.php"),
        "--username=route_b_ops",
        "--email=route_b@example.com",
        "--role=super_admin",
        "--password=PassRouteB12345!"
    ], cwd=unzip_dir_b)
    if code != 0:
        print(f"FAILED create-admin.php: {err}\n{out}")
        sys.exit(1)
    print("✓ create-admin.php created admin user successfully from project root.")

    with open(b_admin_file, 'r', encoding='utf-8') as f:
        b_data = json.load(f)
    assert len(b_data) == 1, "Expected 1 admin user in Route B storage"
    assert b_data[0]["username"] == "route_b_ops"
    assert b_data[0]["email"] == "route_b@example.com"
    assert b_data[0]["role"] == "super_admin"
    assert b_data[0]["password_hash"].startswith("$2y$")
    print("✓ storage/data/admin_users.json updated with new hashed user.")

    # 5. Test login via HTTP
    doc_root = os.path.join(unzip_dir_b, "public_html")
    port = get_free_port()
    server_proc = subprocess.Popen(
        [php_bin, "-S", f"127.0.0.1:{port}", "-t", doc_root],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL
    )
    time.sleep(1)

    try:
        cj = http.cookiejar.CookieJar()
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

        login_page_url = f"http://127.0.0.1:{port}/admin-editor/index.php"
        with opener.open(login_page_url, timeout=60) as resp:
            html = resp.read().decode('utf-8')
        csrf_match = re.search(r'name=["\']csrf_token["\']\s+value=["\']([^"\']+)["\']', html)
        assert csrf_match, "Failed to extract CSRF token"
        csrf_token = csrf_match.group(1)

        login_api_url = f"http://127.0.0.1:{port}/api/editor-login.php"
        post_data = urllib.parse.urlencode({
            "csrf_token": csrf_token,
            "username": "route_b_ops",
            "password": "PassRouteB12345!"
        }).encode('utf-8')
        req = urllib.request.Request(login_api_url, data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
        with opener.open(req, timeout=60) as resp:
            resp_data = json.loads(resp.read().decode('utf-8'))
            assert resp_data.get("success") is True, f"Route B login failed: {resp_data}"
            assert resp_data.get("redirect") == "/admin-editor/dashboard"
        print("✓ Login succeeded with Route B provisioned admin user.")
    finally:
        try:
            server_proc.terminate()
            server_proc.wait(timeout=5)
        except Exception:
            server_proc.kill()

    print("✓ Route B positive test passed completely.")

finally:
    shutil.rmtree(temp_dir_b, ignore_errors=True)

print("\n=== All Admin Provisioning Routes Tests Passed Successfully ===")
