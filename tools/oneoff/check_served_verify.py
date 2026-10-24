import urllib.request

resp = urllib.request.urlopen('http://127.0.0.1:8000/guides/umrah-visa-from-pakistan')
html = resp.read().decode('utf-8')
print("Total [VERIFY] in served HTML:", html.count('[VERIFY]'))
idx = html.find('class="verify"')
if idx != -1:
    print("Found class=\"verify\" at index", idx)
    print("Snippet:", html[idx-30:idx+90])
else:
    print("class=\"verify\" NOT found in served HTML!")
