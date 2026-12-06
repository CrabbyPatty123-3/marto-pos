"""Create an app-only deployment ZIP and a separate school source/knowledge-base ZIP.
The web package uses exact paths, not an upload of the project root.
"""
from pathlib import Path
import zipfile,hashlib,json
root=Path(__file__).resolve().parent.parent
output=root/'outputs';output.mkdir(exist_ok=True)
includes=['environment.php','bootstrap.php','functions.php','actions.php','sales.php','views.php','sessions.php','product-photos.php']
public=['index.php','api.php','receipt-image.php','product-photo.php','robots.txt','assets/app.js','assets/style.css']
runtime=['Dockerfile.vercel','Caddyfile','.dockerignore','.vercelignore','deploy/php.ini']+['app/includes/'+s for s in includes]+['app/public/'+s for s in public]
for name in runtime:
 p=root/name
 if not p.is_file() or p.is_symlink():raise RuntimeError('Missing or symbolic deployment file: '+name)
with zipfile.ZipFile(output/'marto-hosting.zip','w',zipfile.ZIP_DEFLATED) as z:
 for name in runtime:z.write(root/name,name)
with zipfile.ZipFile(output/'marto-hosting.zip') as z:
 assert z.testzip() is None and set(z.namelist())==set(runtime)
# School source is a local knowledge-base artifact, NEVER the Vercel upload.
source=set(runtime+['README.md','AGENTS.md','.gitignore','.htaccess','app/public/.htaccess','app/config/database.example.php','deploy/environment.example'])
for folder in ['database','scripts','tests','docs','references','prototypes','deploy/infinityfree']:
 for p in (root/folder).rglob('*'):
  if not p.is_file() or p.is_symlink():continue
  rel=p.relative_to(root)
  if any(x in rel.parts for x in ['node_modules','.git','__pycache__','.vercel','work','outputs']):continue
  if p.name.startswith('.env') or p.name=='.DS_Store' or p.suffix in ['.key','.pem','.log','.pyc','.zip']:continue
  source.add(str(rel))
for path in ['app/storage/logs/.gitkeep','app/storage/sessions/.gitkeep','Start marto.command','Stop marto.command']:
 if (root/path).exists():source.add(path)
with zipfile.ZipFile(output/'marto-source-and-knowledge-base.zip','w',zipfile.ZIP_DEFLATED) as z:
 for name in sorted(source):z.write(root/name,'POS System (School Proj)/'+name)
manifest={name:hashlib.sha256((root/name).read_bytes()).hexdigest() for name in runtime}
(output/'hosting-manifest.json').write_text(json.dumps(manifest,indent=2)+'\n')
print(f'Hosting package: {len(runtime)} explicitly selected files; no credentials, database exports, logs, sessions, tests or knowledge base.')
print(f'School source and knowledge base: {len(source)} files, private runtime excluded.')
