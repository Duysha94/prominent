# Cuts of the original film inside our shots: they would look like a mistake off the beat.
import json,os,re,sys
from concurrent.futures import ProcessPoolExecutor
from PIL import Image
import numpy as np
R=os.path.dirname(os.path.dirname(os.path.abspath(__file__)));src=open(R+'/ig/films.js').read()
S=sorted({(a,int(n)) for a,n in re.findall(r"'((?:c8|s8|s7|wb|r7|of)@[\d.]+):(\d+)'",src)})
def one(s):
    a,n=s;d=f"{R}/igf/{a.replace('@','_')}";A=[]
    for i in range(n):
        im=Image.open(f'{d}/{i:04d}.jpg');im.draft('L',(270,270));A.append(np.asarray(im.convert('L').resize((54,96)),float))
    q=[np.abs(A[k+1]-A[k]).mean() for k in range(n-1)];m=np.median(q);return a,n,[(k+1,round(v,1)) for k,v in enumerate(q) if v>17 and v>2.6*max(m,1.5)]
if __name__=='__main__':
    with ProcessPoolExecutor(3) as p:
        for a,n,j in p.map(one,S):
            if j:print(a,n,j)
