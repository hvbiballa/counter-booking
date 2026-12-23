# Builds a small icon font + CSS with only the icons used on customer-facing pages.
import re, glob, subprocess, sys
import os
root=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
files=['book.php','terms.php','agreement.php','includes/online.php','includes/customer_auth.php','includes/partials.php',
       'includes/helpers.php','includes/terms.php','includes/public_header.php','includes/public_footer.php','includes/brand.php','home.php','assets/app.js']+glob.glob(root+'/my/*.php')
names=set()
for f in files:
    p=f if f.startswith('/') else root+'/'+f
    names|=set(re.findall(r'\bbi-([a-z0-9]+(?:-[a-z0-9]+)*)', open(p).read()))
# icons added in JS by string building
names|={'eye','eye-slash','check2','file-earmark-pdf','star','star-fill','star-half'}
css=open(root+'/assets/vendor/bootstrap-icons/bootstrap-icons.min.css').read()
rules=dict(re.findall(r'\.bi-([a-z0-9-]+)::before\{content:"\\([0-9a-f]+)"\}', css))
used={n:rules[n] for n in sorted(names) if n in rules}
missing=sorted(n for n in names if n not in rules)
print(len(used),'icons; not icons:', missing)
codes=','.join('U+'+c for c in used.values())
subprocess.check_call(['pyftsubset', root+'/assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2', '--unicodes='+codes,
    '--flavor=woff2', '--output-file='+root+'/assets/vendor/bootstrap-icons/fonts/bootstrap-icons-public.woff2', '--no-hinting', '--layout-features=', '--name-IDs='])
out='/* Bootstrap Icons v1.11.3 (MIT) - only the icons used on customer pages; built by tools/mkicons.py (run it again after adding icons to customer pages) */\n'
out+='@font-face{font-display:block;font-family:bootstrap-icons;src:url("fonts/bootstrap-icons-public.woff2?v=3") format("woff2")}'
out+='.bi::before,[class*=" bi-"]::before,[class^=bi-]::before{display:inline-block;font-family:bootstrap-icons!important;font-style:normal;font-weight:400!important;font-variant:normal;text-transform:none;line-height:1;vertical-align:-.125em;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}'
out+=''.join('.bi-%s::before{content:"\\%s"}' % (n,c) for n,c in used.items())
open(root+'/assets/vendor/bootstrap-icons/bootstrap-icons-public.css','w').write(out+'\n')
