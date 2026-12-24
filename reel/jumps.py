import json,os,sys
from concurrent.futures import ProcessPoolExecutor
from PIL import Image
import numpy as np
R=os.path.dirname(os.path.abspath(__file__)); e=json.load(open(R+'/edl.json'))
def one(i):
    d=f'{R}/foot/{i:02d}'; fs=sorted(os.listdir(d)); a=[]
    for f in fs:
        im=Image.open(d+'/'+f); im.draft('L',(240,135)); a.append(np.asarray(im.convert('L').resize((96,54)),float))
    q=[np.abs(a[k+1]-a[k]).mean() for k in range(len(a)-1)]; m=np.median(q)
    return i,[(k+1,round(v,1)) for k,v in enumerate(q) if v>14 and v>3.2*m]
if __name__=='__main__':
    with ProcessPoolExecutor(4) as p:
        for i,j in p.map(one,[int(x) for x in sys.argv[1:]] or range(len(e['shots']))):
            if j: print(i,e['shots'][i][:4],j)
