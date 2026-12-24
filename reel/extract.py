import json,subprocess,sys,os
from concurrent.futures import ThreadPoolExecutor
R=os.path.dirname(os.path.abspath(__file__)); M=R+'/../wordpress/ak-launch-content/seed/media'; e=json.load(open(R+'/edl.json')); only=[int(x) for x in sys.argv[1:]]
def one(i):
    f,n,s,t,o=e['shots'][i]; d=f'{R}/foot/{i:02d}'; os.makedirs(d,exist_ok=True)
    for x in os.listdir(d): os.remove(d+'/'+x)
    src=e['src'][s].replace('M/',M+'/') if e['src'][s].startswith('M/') else R+'/'+e['src'][s]
    subprocess.run(['ffmpeg','-v','error','-y','-ss',str(t),'-i',src,'-an','-fps_mode','passthrough','-frames:v',str(n),'-vf','scale=1920:1080:flags=lanczos:out_color_matrix=bt601:out_range=pc','-q:v','2','-start_number','0',d+'/%04d.jpg'],check=True)
    return i,len(os.listdir(d)),n
with ThreadPoolExecutor(4) as p:
    for i,g,n in p.map(one,only or range(len(e['shots']))):
        if g!=n: print('short',i,g,n,e['shots'][i])
