import re

p = 'public_html/admin-editor/dashboard.php'
with open(p, 'r', encoding='utf-8') as f:
    text = f.read()

# 1. Add $signoffs variable
target1 = "$faqs = $content['pages']['faqs']['faq_list'] ?? [];"
repl1 = "$faqs = $content['pages']['faqs']['faq_list'] ?? [];\n$signoffs = $content['review_signoff'] ?? [];"
if target1 in text:
    text = text.replace(target1, repl1, 1)

# 2. Add nav item
target2 = '<li><a href="#versions" class="nav-tab-link" data-tab="versions">⏱️ Version History</a></li>'
repl2 = '<li><a href="#signoff" class="nav-tab-link" data-tab="signoff">📜 Scholar Sign-Off</a></li>\n        ' + target2
if target2 in text:
    text = text.replace(target2, repl2, 1)

# 3. Add tab content before tab-versions
signoff_section = """        <!-- Scholar Sign-Off Tab -->
        <section id="tab-signoff" class="tab-pane">
          <div class="admin-card">
            <div class="admin-card-header">
              <div>
                <h3 style="margin: 0; font-size: 1.15rem; color: #0F172A;">Religious Scholar Review &amp; Sign-Off</h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748B;">Pre-launch requirement: Record formal verification from a recognized Islamic scholar for the 7 pages covering ritual obligations.</p>
              </div>
              <button id="btn-save-signoffs" class="btn btn-primary btn-sm">Save Sign-Offs</button>
            </div>

            <table class="admin-table">
              <thead>
                <tr>
                  <th>Page / Topic</th>
                  <th>Type</th>
                  <th>Scholar Name</th>
                  <th>Review Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $signoffPages = [
                    'how-to-perform-umrah' => ['How to Perform Umrah', 'Guide'],
                    'umrah-ka-tareeqa' => ['Umrah Ka Tareeqa (Urdu)', 'Guide'],
                    'ihram-rules' => ['Ihram Rules & Prohibitions', 'Guide'],
                    'umrah-for-women' => ['Umrah for Women', 'Guide'],
                    'hajj-vs-umrah' => ['Hajj vs Umrah Comparison', 'Guide'],
                    'ramadan-umrah-packages' => ['Ramadan Umrah Packages (Taraweeh/Itikaf)', 'Service'],
                    '15-days-umrah-package' => ['15 Days Umrah Package (Ritual Itinerary)', 'Service'],
                ];
                foreach ($signoffPages as $slug => $info):
                    $curSignoff = $signoffs[$slug] ?? ['name' => '', 'date' => ''];
                    $isSigned = !empty(trim($curSignoff['name'])) && !empty(trim($curSignoff['date']));
                ?>
                <tr>
                  <td>
                    <strong><?= htmlspecialchars($info[0], ENT_QUOTES, 'UTF-8') ?></strong>
                    <div style="font-size: 0.78rem; color: #64748B;"><code><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></code></div>
                  </td>
                  <td><span class="badge-pill" style="background: #E2E8F0; color: #334155;"><?= $info[1] ?></span></td>
                  <td>
                    <input type="text" class="form-control signoff-name" data-slug="<?= $slug ?>" placeholder="e.g. Mufti Muhammad Tariq" value="<?= htmlspecialchars($curSignoff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="padding: 0.4rem 0.6rem; font-size: 0.88rem;">
                  </td>
                  <td>
                    <input type="date" class="form-control signoff-date" data-slug="<?= $slug ?>" value="<?= htmlspecialchars($curSignoff['date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="padding: 0.4rem 0.6rem; font-size: 0.88rem;">
                  </td>
                  <td>
                    <?php if ($isSigned): ?>
                      <span class="badge-pill badge-verified">✓ Signed Off</span>
                    <?php else: ?>
                      <span class="badge-pill badge-pending">Pending Review</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

"""

target3 = '<section id="tab-versions" class="tab-pane">'
if target3 in text:
    text = text.replace(target3, signoff_section + '        ' + target3, 1)

# 4. Add JS handler for saving sign-offs
js_handler = """    // Save Scholar Sign-Offs
    const btnSaveSignoffs = document.getElementById('btn-save-signoffs');
    if (btnSaveSignoffs) {
      btnSaveSignoffs.addEventListener('click', async () => {
        const signoffData = {};
        document.querySelectorAll('.signoff-name').forEach(input => {
          const slug = input.getAttribute('data-slug');
          const dateInput = document.querySelector(`.signoff-date[data-slug="${slug}"]`);
          signoffData[slug] = {
            name: input.value.trim(),
            date: dateInput ? dateInput.value.trim() : ''
          };
        });

        const csrf = document.getElementById('admin_csrf_token').value;
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('type', 'review_signoff');
        fd.append('slug', 'signoffs');
        fd.append('data', JSON.stringify(signoffData));

        try {
          const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
          const res = await resp.json();
          if (res.success) {
            alert('✓ Scholar review sign-offs saved to draft.');
            showDraftBanner();
          } else {
            alert('Error: ' + res.message);
          }
        } catch (e) {
          alert('Network or server error while saving sign-offs.');
        }
      });
    }

"""

target4 = "    // Delete Guide Item"
if target4 in text:
    text = text.replace(target4, js_handler + target4, 1)

with open(p, 'w', encoding='utf-8') as f:
    f.write(text)

print("Updated public_html/admin-editor/dashboard.php with Scholar Sign-Off management successfully.")
