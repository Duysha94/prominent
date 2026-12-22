/**
 * AK Studio — the glass mark.
 *
 * The AK mark, cut from thick glass, travels down the page above the content.
 * It really refracts what is under it: each frame the pictures, films and type
 * near the mark are drawn into a hidden picture of the page, and the glass
 * bends that picture. The page itself stays ordinary HTML underneath, so it
 * can be read, selected and clicked exactly as before.
 *
 * Plain WebGL 2, no library. Without WebGL 2, with reduced motion or on a
 * data-saver connection nothing is loaded into the page and it looks the same
 * minus the glass.
 */
(() => {
	const d = document;
	const root = d.documentElement;
	const gsap = window.gsap;
	const ST = window.ScrollTrigger;
	if (!gsap || !ST || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	if (navigator.connection && navigator.connection.saveData) return;

	/* The two letters: centre, size, positions, normals, triangles (baked from the logo). */
	const GEO = [{"h":[-0.18502,0,0],"s":[0.62995,0.45056,0.1163],"k":366,"t":354,"P":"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","N":"CvJ+AA3vfQAC9n8AABN+AAAVfQADD34A7fl9AA7xfQADBH8ACfV+AO8DfgD1+n4AAAB/AAz9fgAAAH8ABPeBAAzugwAK8oIAAQ6CAAAVgwAADoIACAKBAPryggDwAIIAC/WCAO8CggD69YIA+wiBAAoIggAAAIEA+d56AA7PdAAA03cAAKpdABOsXQAAoFMAAJE/AACPOgAAiCoAAHjWAAB96QAAfOQAAH/3AAB/+wAAfwUAAH8JAAB9FwAAfBwAAHgqAACI1gAAkcEAAI/GAACgrQAAqqMADK+fAADDkQAT0YwA9NqHAB/VcwAouGEANbZYADS7XQBDqD8AQqQ6AEqeIQBImxwATZsJAEqZBwBNm/sASpn5AEyd6QBIm+QARqTLAEKkxgA6tK0ANbaoACSyowAf1Y0AHtRzADO0WAA/ojoARZkcAEeXBwBHl/kARZnkAD+ixgAztKgAHtSNACPWcwA8uFUASKY2AEydGQBMmwYATJv5AEud5QBHpskAPLiqADa7pQAl1o4AH9uKABv7fAA0z2kAPsVeAEq0RQBRpicAUaAPAFGeAgBRn/kAUqPmAFCszQBMuLgAR66+AD3GoQBFva0ARMKoADfFngAU/YMAEx96AAUwdgAQDH0AEjxvAA5OYwAYW1UACDZyAApdVgAPZE0AFnE1AAdyOAANfBoAA3wbAAZ/BwABfwcABH/+AAJ/+gAIfvEABnznABB42QAKcsoAFme5AAtdqgAWUaEABzaNABJDlQAWEYQAADVzAAZYWwD/W1gA/3E6AP98HAD/fwcA/3/5AP985AD/ccYA/1uoAAA1jQAAPW8A+WJQAAB1MQALfBgADn4GAA9++QAOe+UACHPLAAdvwwD+WKUA+zWNAM/qjQDd+IYA3fiGAOsGgwCLJCIAiyQiAIskIgDidNcA4nTXAOJ01wDlZ0UA/XM2AAx9FAAQexsABXcsABt8DAAdfAIAHHz6ABV87QD2fgYADHrgAApouADheRYA4XkWAOxMnADFEm8A2AV4AMUSbwCmG6sAphurAKYbqwDs930A7Pd9ABa+agAasWAAGrFgACOVOwAepVQAIZxGACaNJwAnihsAJ4kVACeIDgAniAoAJ4cGACeHAwAnhwEAJ4f+ACeH/QAniPgAJ4j3ACeJ7gAnie0AJozeACaM3AAlj9QAI5bDABa9lgAasaAAGrGgACChsgAepqwAyU5UANQ/ZQDIT1IA8xN9AOAucgDUP2UAwFs9AL1fMwC7YigAu2IqALhmFgC4ZhcAt2cLALdnCgC2aAMAtmgCALZo/wC2aP0At2f6ALdn9AC3Z/AAuGbmALll4QC8YNEAwVrBAMZTswDNSKUA1D+bANQ/mwD7CIEA8xKDAAn9fwAh9noAMPF1ACnzdwBo4EMAYuJLAGngPwBs3zoAdN0lAHXdIQB43BIAedwOAHrcBQB63AMAetz+AHrc+wB53PQAeNztAHbc4wB03dkAb9/MAGfhvQBi4rUAS+mcAFbmpgBL6ZwAQOyUAA78ggAw8YsAFfqDAOnyfADL3m4A3PV5AN7reQC91mQAts9bAK3ITgDF2WkAtstZALbPWwClwj8ApcA9AKG8MgCtxkwAobswAJy3GgCbthYAmrUIAJq0BQCatP0AmrX4AJu17wCct+QAnrnYAKO+yQCowrwAs8uqALjPpACx3aMAyPiOAMLWmgDM3pEAzfuMAOvyhADZ7YkA2gZ5AMwJdADVDXcArRhdAKYOWQCWHz8AkBA6AIojIQCHGxwAhiQJAIYkBQCGJPsAhiT3AIgj6QCKI98AkSHLAJITwwCkG60ApgynAKgKpQDH/Y4AzAaMAM8CiwDa9HkAwwBvAKAAUwCPADoAeADWAH0A6QB8AOQAfwD3AH8A+wB/AAUAfwAJAH0AFwB8ABwAeAAqAIgA1gCRAMEAqgCjANMAiQDe+YYA","I":"AAABAAIAAwAEAAUABgAHAAgACQAAAAIACgAGAAgACwAKAAgAAgALAAgAAgAIAAwACQACAAwADQAJAAwABQANAAwABQAMAA4ADwAQABEAEgATABQAFQAWABcADwARABgAFQAXABkAFQAZABoAFQAaAA8AGwAVAA8AGwAPABgAGwAYABwAGwAcABIAHQAbABIACwACAB4AAgAfAB4AIAAfACEAHwAiACEAIQAjACQAIwAlACQAJAAlACYAJwAoACkAKQAoACoAKAArACoAKgArACwAKwAtACwALAAtAC4ALQAvAC4ALgAvADAAMQAyADMAMwAyADQAMgA1ADQANAA2ADcANgA4ADcAOQA4ABoAOAAPABoAAgABAB8AAQA6AB8AHwA6ADsAOgA8ADsAPQA8AD4APAA/AD4APgA/AEAAPwBBAEAAQABBAEIAQQBDAEIAQgBDAEQAQwBFAEQARABFAEYARQBHAEYARgBHAEgARwBJAEgASABJAEoASQBLAEoATABLADgASwBNADgAOABNAA8ATQAQAA8AAQAAADoAAABOADoAOgBOADwATgBPADwAPABPAD8ATwBQAD8APwBQAEEAUABRAEEAQQBRAEMAUQBSAEMAQwBSAEUAUgBTAEUARQBTAEcAUwBUAEcARwBUAEkAVABVAEkASQBVAEsAVQBWAEsASwBWAE0AVgBXAE0ATQBXABAAVwARABAAAAAJAE4ACQBYAE4ATgBYAE8AWABZAE8ATwBZAFAAWQBaAFAAUABaAFEAWgBbAFEAUQBbAFIAWwBcAFIAUgBcAFMAXABdAFMAUwBdAFQAXQBeAFQAVABeAFUAXgBfAFUAVQBfAFYAXwBgAFYAVgBhAFcAYQBiAFcAVwBjABEAYwAYABEACQANAFgADQBkAFgAWABlAFkAZgBnAFkAWQBnAFoAZwBoAFoAWgBoAFsAaABpAFsAWwBpAFwAaQBqAFwAXABqAF0AagBrAF0AXQBrAF4AawBsAF4AXgBsAF8AbABtAF8AXwBtAGAAbQBuAG8AYQBwAGIAcQByAHMAYwB0ABgAdAAcABgADQAFAHUABQB2AHcAeAB5AHoAewB8AHoAegB9AH4AfAB/AH4AfgB/AIAAfwCBAIAAgACBAIIAgQCDAIIAggCDAIQAgwCFAIQAhACFAIYAhQCHAIYAhgCHAIgAhwCJAIgAiACJAIoAiQCLAIoAigCLAIwAiwCNAI4AjwCNABwAjQASABwABQAEAHYABACQAHYAewCQAJEAkACSAJEAfACSAH8AkgCTAH8AfwCTAIEAkwCUAIEAgQCUAIMAlACVAIMAgwCVAIUAlQCWAIUAhQCWAIcAlgCXAIcAhwCXAIkAlwCYAIkAiQCYAIsAmACZAIsAiwCZAI0AmQCaAI0AjQCaABIAmgATABIABAADAJAAAwCbAJAAkACbAJIAmwCcAJIAkgCcAJMAnACdAJMAkwCdAJQAnQCeAJQAlACeAJUAngCfAJUAlQCfAJYAnwCgAJYAlgCgAJcAoAChAJcAlwChAJgAoQCiAJgAmACjAJkAowCkAJkAmQCkAJoApAClAJoAmgClABMApQAUABMApgCnAKgApwCpAKgAqgCrAKwArQCuAK8AnACwALEAsgCzALQAnQCzAJ4AswC1AJ4AngC1AJ8AtQC2AJ8AnwC2AKAAtgC3AKAAoAC3AKEAtwC4AKEAoQC4AKIAuAC5ALoAowC7AKQAuQC8AL0ApAC+AKUAvwDAAMEAwgDDAMQAwADFAMYAxwDIAMkAyADKAMsAzADKAM0AygDOAM0AzQDOAM8AzgDQAM8AzwDQANEA0ADSANEA0QDSANMA0gDUANMA0wDUANUA1ADWANUA1QDWANcA1gDYANcA1wDYANkA2ADaANkA2QDaANsA2gDcANsA2wDcAN0A3ADeAN0A3wDgAOEA4gDjAOEA5ADlAOYA5wDoAOkA6gDrAOwA6wDtAOwA7ADtAO4A7QDvAO4A7gDvAPAA7wDxAPAA8ADxAPIA8QDzAPIA8gDzAPQA8wD1APQA9AD1APYA9QD3APYA9gD3APgA9wD5APgA+AD5APoA+QD7APoA+gD7APwA+wD9APwA/AD+AP8AAAEBAQIBAwEEAQUBBAEGAQUBBwEIAQkBCAEKAQkBCQEKAQsBCgEMAQsBCwEMAQ0BDAEOAQ0BDQEOAQ8BDgEQAQ8BDwEQAREBEAESAREBEQESARMBEgEUARMBEwEUARUBFAEWARUBFQEWARcBFgEYARcBFwEYARkBGAEaARsBHAEdAR4BHwEgAR4BIQEGACIBBgAjASQBJQEmAScBKAEpASoBKwEsAS0BLgEvAS0BLQEvATABLwExATABMAExATIBMQEzATIBMgEzATQBMwE1ATQBNAE1ATYBNQE3ATYBNgE3ATgBNwE5ATgBOAE5AToBOQE7AToBOgE7ATwBPQE+AT8BQAFBAUIBQwEXAEIBBgAKAEQBCgBFAUQBRgFFAUcBRQFIAUcBRwFIAUkBSAFKAUkBSQFKAUsBSgFMAUsBSwFMAU0BTAFOAU0BTQFOAU8BTgFQAU8BTwFQAVEBUAFSAVEBUQFSAVMBUgFUAVMBUwFUAVUBVAFWAVUBVwFWAVgBVgFZAVgBWgFZARcAWQEZABcACgALAEUBCwBbAUUBRQFcAUgBXAFdAUgBSAFdAUoBXQFeAUoBSgFeAUwBXwFgAWEBYQFgAWIBYAFjAWIBYgFjAWQBYwFlAWQBZAFlAWYBZQFnAWYBZgFnAWgBaQFqAVQBVAFqAVYBagFrAVYBVgFrAVkBawFsAVkBWQFtARkAbQEaABkA"},{"h":[0.28686,-0.02291,0],"s":[0.42628,0.39738,0.1163],"k":386,"t":324,"P":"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","N":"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","I":"AAABAAIAAwAEAAAAAwAAAAIAAwACAAUABgADAAUABwAGAAUACAAJAAoACAAKAAcACwAMAA0ADQAOAA8ACwANAA8AEAALAA8AEAAPABEAEAARABIAEwAUABUAEgATABUAFgAFABcABQAYABcAGQAYABoAGAAbABoAGgAbABwAGwAdABwAHAAdAB4AHwAgACEAIQAgACIAIAAjACIAIgAjACQAIwAlACQAJAAlACYAJQAnACYAJgAnACgAKQAqACsAKwAqACwAKgAtACwALAAtAC4ALQAvAC4AMAAvADEALwAyADEAMwA0ADUANgA3ADgANQA5ADoANwA7ADwAOgA9AD4APwBAAD4APgBAAEEAQABCAEEAQQBCAEMAQgBEAEMAQwBEAEUARABGAEUARQBGAEcARgBIAEcARwBIAEkASABKAEkASQBKAEsASgBMAEsASwBNAE4ATwBQAFEAUgBTAFQAVQBWAFcAWABZAFoAWwBcAFoAWgBdAF4AXwBgAF4AXgBgAGEAYABiAGEAYQBiAGMAYgBkAGMAYwBkAGUAZABmAGUAZQBmAGcAZgBoAGcAZwBoAGkAaABqAGkAaQBqAGsAagBsAGsAawBsAG0AbABuAG8AcABxAHIAcwB0AHUAdgB3AHgAdwB5AHoAewB8AH0AfgB/AIAAgQCCAIMAfwCEAIUAgwCGAIcAiACJAIcAhwCKAIsAjACNAIsAiwCOAI8AjgCQAI8AjwCQAJEAkACSAJEAkQCSAJMAkgCUAJMAkwCUAJUAlgCXAJUAlQCYAJkAmgCbAJkAmQCcAJ0AngCfAKAAoQCfAKIAnwANAKMAAAAEAH8ABACkAH8AfwClAIQApQCmAIQAhACmAKcApgCoAKcAqQCoAKoAqACrAKoArACrAK0AqwCuAK0ArQCuAK8ArgCwAK8ArwCwALEAsACyALEAswCyALQAsgC1ALQAtgC1AJsAtQC3AJsAngC3AJ8AtwC4AJ8AnwC5AA0AuQAOAA0ABAADALoAAwC7ALoAvAC7AL0AuwC+AL0AvQC/AMAAvwDBAMAAwADBAMIAwQDDAMIAwgDDAMQAwwDFAMQAxADFAMYAxQDHAMYAxgDHAMgAxwDJAMgAyADJAMoAyQDLAMoAygDLAMwAywDNAMwAzADOAM8AzgDQAM8A0QDQAA4A0AAPAA4AAwAGALsA0gDTALsAuwDUANUA1gDXANgA2ADXANkA1wDaANkA2QDaANsA2gDcANsA2wDcAN0A3ADeAN0A3QDeAN8A3gDgAN8A3wDgAOEA4ADiAOEA4QDiAOMA4gDkAOMA4wDkAOUA5ADmAOcA6ADpAOoA6wDsAO0A0ADuAA8A7wDwAA8A8QAHAPIABwDzAPQA9QD2APcA+AD5APcA9wD5APoA+QD7APoA+gD7APwA+wD9APwA/AD9AP4A/QD/AP4A/gD/AAAB/wABAQABAAEBAQIBAQEDAQIBAgEDAQQBAwEFAQQBBAEFAQYBBQEHAQYBBgEHAQgBBwEJAQoBCwEJAQwBCQESABEADQEOAQ8BDgEQAQ8BDwEQAREBEAESAREBEQETARQBEwEVARQBFAEVARYBFwEYARkBGQEYARoBGAEbARoBGgEbARwBGwEdARwBHAEdAR4BHQEfAR4BHgEfASABIQEiASMBIwEiASQBIgElASQBJAElASYBJQEnASYBJgEnASgBJwEpASgBDgEqARABKgErARABEAErASwBLQEuAS8BLwEuATABLgExATABMAExATIBMQEzATIBMgEzATQBMwE1ATQBNAE1ATYBNQE3ATYBNgE3ATgBNwE5ATgBOAE5AToBOQE7AToBOgE7ATwBOwE9ATwBPAE9AT4BPwFAAScBJwFAASkBQAFBASkBCQBCAS0BQgFDAS0BLQFDAS4BQwFEAS4BLgFEATEBRAFFATEBMQFFATMBRQFGATMBMwFGATUBRgFHATUBNQFHATcBRwFIATcBNwFIATkBSAFJATkBOQFJATsBSQFKATsBOwFKAT0BSgFLAT0BPQFLAUwBSwFNAUwBTAFNARQATQFOARQATwFQAVEBUAFSAVEBUQFSAVMBVAFVAUQBRAFVAUUBVQFWAUUBRQFWAUYBVgFXAUYBRgFXAUcBVwFYAUcBRwFYAUgBWAFZAUgBSAFZAUkBWQFaAUkBSQFaAUoBWgFbAUoBSgFbAUsBWwFcAUsBSwFcAU0BXQFeAV8BXwFeAWABXgFhAWABCABiAVQBYgFjAVQBVAFjAVUBYwFkAVUBVQFkAVYBZAFlAVYBVgFlAVcBZQFmAVcBVwFmAVgBZgFnAVgBWAFnAVkBZwFoAVkBWQFoAVoBaAFpAVoBWgFpAVsBaQFqAVsBWwFqAVwBagFrAVwBXAFrAWwBawFtAWwBbAFtARUAbQFuARUAYgEWAGMBFgBvAWMBYwFwAWQBcAFxAWQBZAFxAWUBcQFyAWUBZQFyAWYBcwF0AXUBdQF0AXYBdAF3AXYBdgF3AXgBdwF5AXgBeAF5AXoBeQF7AXoBegF7AXwBfQF+AWoBagF+AWsBfgF/AWsBawF/AW0BfwGAAW0BbQGBAW4BgQExAG4B"}];

	const TAU = Math.PI * 2;
	const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
	const mix = (a, b, t) => a + (b - a) * t;
	const ease = (t) => (t <= 0 ? 0 : t >= 1 ? 1 : t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
	const bytes = (s) => Uint8Array.from(atob(s), (c) => c.charCodeAt(0)).buffer;

	/* ── Shaders ───────────────────────────────────────────────────── */
	const HEAD = '#version 300 es\nprecision highp float;precision highp int;\n';
	const QUAD_V = HEAD + `in vec2 a;uniform vec4 r;uniform float ang;uniform vec2 V;out vec2 u;out vec2 p;
	void main(){u=a;vec2 q=(a-.5)*r.zw;float c=cos(ang),s=sin(ang);p=r.xy+vec2(q.x*c-q.y*s,q.x*s+q.y*c);vec2 n=p/V*2.-1.;gl_Position=vec4(n.x,-n.y,0.,1.);}`;
	/* One piece of the page: a colour, a picture or film, type, the film's shade, a photo's shade. */
	const QUAD_F = HEAD + `in vec2 u;in vec2 p;out vec4 o;uniform sampler2D t;uniform int m;uniform vec4 clip;uniform float rad;uniform vec4 uvr;uniform vec4 col;uniform float al;
	void main(){vec2 c=(clip.xy+clip.zw)*.5,h=(clip.zw-clip.xy)*.5,q=abs(p-c)-(h-rad);float e=length(max(q,0.))+min(max(q.x,q.y),0.)-rad;float k=al*(1.-smoothstep(-.6,.6,e));if(k<=0.)discard;
	vec4 x=m==0?vec4(col.rgb*col.a,col.a):m==1?vec4(texture(t,uvr.xy+u*uvr.zw).rgb,1.):m==2?texture(t,uvr.xy+u*uvr.zw):vec4(0.);
	if(m==3){float y=u.y,g=y<.24?mix(.85,.25,y/.24):y<.52?mix(.25,.35,(y-.24)/.28):y<.82?mix(.35,.9,(y-.52)/.3):mix(.9,1.,(y-.82)/.18);float v=clamp((length((u-vec2(.5,.38))/vec2(1.3,.9))-.35)/.65,0.,1.)*.75;g=1.-(1.-g)*(1.-v);x=vec4(col.rgb*g,g);}
	o=x*k;}`;
	const GLASS_V = HEAD + `layout(location=0) in vec3 pos;layout(location=1) in vec3 nor;uniform mat3 R;uniform vec3 c;uniform float s;uniform vec2 V;uniform float C;uniform float flatten;centroid out vec3 w;centroid out vec3 n;centroid out vec3 l;
	void main(){l=pos/60000.;w=R*(l*s)+c;n=R*(nor/127.);vec3 q=w;if(flatten>.5){q.xy+=vec2(.34,-.5)*q.z;q.z=0.;}float k=C-q.z,N=.03*C,F=4.*C;gl_Position=vec4(q.x*C*2./V.x,q.y*C*2./V.y,(F+N)/(F-N)*k-2.*F*N/(F-N),k);}`;
	const BACK_F = HEAD + `centroid in vec3 w;centroid in vec3 n;centroid in vec3 l;out vec4 o;uniform float C;uniform vec3 c;uniform float s;void main(){vec3 e=vec3(0.,0.,C);o=vec4(normalize(n),(distance(w,e)-distance(c,e))/s);}`;
	const FLAT_F = HEAD + `centroid in vec3 w;centroid in vec3 n;centroid in vec3 l;out vec4 o;void main(){o=vec4(1.);}`;
	const FRONT_F = HEAD + `centroid in vec3 w;centroid in vec3 n;centroid in vec3 l;out vec4 o;uniform sampler2D page;uniform sampler2D back;uniform vec2 V;uniform vec2 px;uniform float C;uniform float s;uniform vec3 c;uniform float time;uniform float light;uniform float show;uniform int taps;uniform vec3 paper;uniform mat3 R;
	float box(float x,float c,float h,float f){return smoothstep(h+f,h-f,abs(x-c));}
	/* The studio around the glass: tall white strips, a top box, the brand's orange from below. */
	vec3 studio(vec3 d){float a=atan(d.x,d.z)+light;a=mod(a+3.14159,6.28318)-3.14159;float y=d.y;vec3 k=vec3(.012,.013,.016);
	k+=vec3(1.,.97,.93)*4.2*box(a,-.95,.07,.05)*box(y,.1,.75,.12);k+=vec3(.95,.97,1.)*1.9*box(a+y*.55,.5,.17,.05)*box(y,.1,.62,.2);k+=vec3(.95,.97,1.)*.9*box(a+y*.55,.16,.05,.03)*box(y,.1,.62,.2);k+=vec3(1.,.8,.66)*.8*box(a+y*.55,-.42,.2,.16)*box(y,-.05,.5,.3);k+=vec3(1.)*3.*box(a,2.35,.05,.05)*box(y,0.,.8,.1);
	k+=vec3(1.,.42,.1)*2.4*box(a,-2.3,.3,.2)*box(y,-.1,.7,.2);k+=vec3(1.,.95,.88)*1.5*smoothstep(.74,.95,y);k+=vec3(1.,.36,.07)*1.7*smoothstep(-.35,-.95,y);return k;}
	vec3 room(vec3 d){float a=d.x*1.5+sin(light)*.5,y=d.y*1.5;return vec3(1.,.95,.9)*.5*smoothstep(.16,.0,abs(a-.12)-.07)*smoothstep(-.8,.35,y+a*.6)+vec3(.8,.88,1.)*.2*smoothstep(.34,.0,abs(a+.42)-.12)+vec3(1.,.42,.12)*.62*smoothstep(.12,-.5,y+a*.4)*smoothstep(1.1,.1,abs(a+.1));}
	/* The far side of the letter behind this point: its slope and how thick the glass is. */
	void far(ivec2 c,vec3 f,vec3 N,float dw,out vec3 B,out float t){vec4 b=texelFetch(back,c,0);if(length(b.xyz)<.1){B=-N;t=s*.02;return;}B=normalize(b.xyz);float z=dot(B,R[2]),k=smoothstep(.75,1.,abs(z));if(abs(z)>.985)B=R[2]*sign(z);B=normalize(B+f*k*sign(z));t=clamp(b.w*s-dw,s*.004,s*.5);}
	vec2 bend(vec3 I,vec3 N,vec3 B,float t,float ior,out vec3 q){vec3 a=refract(I,N,1./ior);vec3 p=w+a*t;vec3 b=refract(a,-B,ior);if(dot(b,b)<.01)b=reflect(a,-B);q=b;float z=min(b.z,-.22);float k=clamp(p.z,s*.06,s*.9)/-z;vec2 h=p.xy+b.xy*min(k,s*1.15);return vec2(h.x/V.x+.5,h.y/V.y+.5);}
	vec3 cubic(vec2 h){vec2 z=vec2(textureSize(page,0)),x=h*z-.5,i=floor(x),f=x-i,f2=f*f,f3=f2*f;vec2 a=(1.-f)*(1.-f)*(1.-f)/6.,b=(4.-6.*f2+3.*f3)/6.,c=(1.+3.*f+3.*f2-3.*f3)/6.,e=f3/6.,g=a+b,k=c+e;vec2 p0=(i-.5+b/g)/z,p1=(i+1.5+e/k)/z;
	return (textureLod(page,p0,0.).rgb*g.x+textureLod(page,vec2(p1.x,p0.y),0.).rgb*k.x)*g.y+(textureLod(page,vec2(p0.x,p1.y),0.).rgb*g.x+textureLod(page,p1,0.).rgb*k.x)*k.y;}
	void main(){vec3 I=normalize(w-vec3(0.,0.,C));vec3 N=normalize(n);if(dot(N,I)>0.)N=-N;
	/* Poured glass is never quite flat: a slow wave and a slight dome give every face some lens. */
	vec3 f=R*vec3(l.xy*.62+.035*vec2(sin(l.y*17.+l.x*6.+time*.35),cos(l.x*15.-l.y*5.-time*.3)),0.);float face=smoothstep(.75,1.,abs(dot(N,R[2])));N=normalize(N+f*face*sign(dot(N,R[2])));
	ivec2 fc=ivec2(gl_FragCoord.xy*px);float dw=distance(w,vec3(0.,0.,C))-distance(c,vec3(0.,0.,C));
	vec3 acc=vec3(0.),sum=vec3(0.),q,B,Bm=vec3(0.),qm=vec3(0.);float t,tm=0.,j=.5;
	far(fc,f,N,dw,B,t);vec2 ts=vec2(textureSize(page,0)),hm=bend(I,N,B,t,1.41,q)*ts;float gw=max(length(dFdx(hm)),length(dFdy(hm))),sw=length(bend(I,N,B,t,1.535,q)*ts-hm)/float(taps);float lod=clamp(log2(max(min(gw,6.),sw*1.3)),0.,4.);bool big=lod<.05&&gw<.8;
	/* Each colour of the spectrum looks at a slightly different spot of the far side, which also smooths its edges. */
	for(int i=0;i<taps;i++){float x=(float(i)+j)/float(taps);vec3 weight=clamp(vec3(1.5-abs(x-.12)*4.2,1.4-abs(x-.5)*4.2,1.5-abs(x-.88)*4.2),0.,1.)+.02;
	for(int k=0;k<2;k++){float r=float(i*2+k)*2.4;far(fc+ivec2(round(vec2(cos(r),sin(r))*1.45)),f,N,dw,B,t);vec2 h=bend(I,N,B,t,mix(1.41,1.535,x),q);acc+=(big?cubic(h):textureLod(page,h,lod).rgb)*weight;sum+=weight;qm+=q;Bm+=B;tm+=t;}}
	vec3 g=acc/sum;qm=normalize(qm);B=normalize(Bm);t=tm/float(taps*2);
	/* On a dark page the glass still catches the soft light of the room behind it. */
	float dim=1.-smoothstep(.04,.34,dot(g,vec3(.3,.6,.1)));g+=dim*room(qm);
	/* Rays that never reach the page leave towards the studio lights: bright cut edges on a dark page. */
	float lost=smoothstep(-.42,-.08,qm.z);g=mix(g,studio(qm)*.62,lost*.92);
	g*=exp(-t/s*vec3(.55,.75,1.));
	float F=.04+.96*pow(1.-max(dot(-I,N),.2),5.);vec3 sp=studio(reflect(I,N))*(F*1.5+.1);vec3 sb=studio(reflect(I,-B))*.05;sp=1.-exp(-(sp+sb)*1.25);
	g=1.-(1.-clamp(g,0.,1.))*(1.-sp);g+=vec3(1.,.55,.25)*.05*pow(1.-max(dot(-I,N),0.),2.);
	/* Where a rounded edge is thinner than a pixel it cannot be drawn exactly: settle on its average instead of sparkling. */
	float thin=max(smoothstep(.35,1.1,length(dFdx(n))+length(dFdy(n))),1.-smoothstep(.04,.26,dot(-I,N)));g=mix(g,textureLod(page,gl_FragCoord.xy*px/vec2(textureSize(back,0)),1.5).rgb*.62+vec3(.2,.17,.15),thin);
	o=vec4(g,1.)*show;}`;
	/* What the glass throws on the page: a soft shadow and a little gathered light. */
	const CAST_F = HEAD + `in vec2 u;in vec2 p;out vec4 o;uniform sampler2D t;uniform float al;void main(){vec2 q=vec2(u.x,1.-u.y);float a=0.,b=0.;for(int i=0;i<8;i++){float k=float(i)*.785;vec2 e=vec2(cos(k),sin(k));a+=textureLod(t,q+e*.05,5.).r;b+=textureLod(t,q+e*.018,3.4).r;}a/=8.;b/=8.;o=vec4(vec3(1.,.46,.16)*a*.09,b*.26)*al;}`;

	const boot = () => {
		const canvas = d.createElement('canvas');
		canvas.className = 'glass';
		canvas.setAttribute('aria-hidden', 'true');
		const gl = canvas.getContext('webgl2', { alpha: true, antialias: true, premultipliedAlpha: true, powerPreference: 'high-performance' });
		if (!gl || gl.isContextLost()) return;
		const half = gl.getExtension('EXT_color_buffer_float') || gl.getExtension('EXT_color_buffer_half_float');
		if (!half) return;

		const program = (vs, fs) => {
			const p = gl.createProgram();
			for (const [type, src] of [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]]) {
				const s = gl.createShader(type);
				gl.shaderSource(s, src);
				gl.compileShader(s);
				if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error('glass: ' + gl.getShaderInfoLog(s));
				gl.attachShader(p, s);
			}
			gl.linkProgram(p);
			const u = {};
			for (let i = 0, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS); i < n; i++) {
				const { name } = gl.getActiveUniform(p, i);
				u[name] = gl.getUniformLocation(p, name);
			}
			return { p, u, a: gl.getAttribLocation(p, 'a') };
		};
		let quadP, backP, flatP, frontP, castP;
		try {
			quadP = program(QUAD_V, QUAD_F); backP = program(GLASS_V, BACK_F); flatP = program(GLASS_V, FLAT_F); frontP = program(GLASS_V, FRONT_F); castP = program(QUAD_V, CAST_F);
		} catch (e) {
			console.warn(e.message);
			return;
		}

		const letters = GEO.map((g) => {
			const vao = gl.createVertexArray();
			gl.bindVertexArray(vao);
			[[g.P, gl.SHORT, 8], [g.N, gl.BYTE, 4]].forEach(([data, type, stride], i) => {
				gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
				gl.bufferData(gl.ARRAY_BUFFER, bytes(data), gl.STATIC_DRAW);
				gl.enableVertexAttribArray(i);
				gl.vertexAttribPointer(i, 3, type, false, stride, 0);
			});
			gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
			gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, bytes(g.I), gl.STATIC_DRAW);
			return { vao, n: g.t * 3, home: g.h, size: g.s, R: new Float32Array(9), c: [0, 0, 0], s: 1, on: false };
		});
		const quadVao = gl.createVertexArray();
		gl.bindVertexArray(quadVao);
		gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([0, 0, 1, 0, 0, 1, 1, 1]), gl.STATIC_DRAW);
		gl.enableVertexAttribArray(0);
		gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
		for (const p of [quadP, castP]) if (p.a > 0) { gl.enableVertexAttribArray(p.a); gl.vertexAttribPointer(p.a, 2, gl.FLOAT, false, 0, 0); }

		const target = (internal, format, type, mips, depth) => {
			const t = { tex: gl.createTexture(), fb: gl.createFramebuffer(), rb: depth ? gl.createRenderbuffer() : null, w: 0, h: 0 };
			t.size = (w, h) => {
				w = Math.max(1, Math.round(w)); h = Math.max(1, Math.round(h));
				if (w === t.w && h === t.h) return;
				t.w = w; t.h = h;
				gl.bindTexture(gl.TEXTURE_2D, t.tex);
				gl.texImage2D(gl.TEXTURE_2D, 0, internal, w, h, 0, format, type, null);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, mips ? gl.LINEAR_MIPMAP_LINEAR : gl.NEAREST);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, mips ? gl.LINEAR : gl.NEAREST);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, mips ? gl.MIRRORED_REPEAT : gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, mips ? gl.MIRRORED_REPEAT : gl.CLAMP_TO_EDGE);
				gl.bindFramebuffer(gl.FRAMEBUFFER, t.fb);
				gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t.tex, 0);
				if (t.rb) {
					gl.bindRenderbuffer(gl.RENDERBUFFER, t.rb);
					gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, w, h);
					gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, t.rb);
				}
			};
			return t;
		};
		const pageT = target(gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, true, false);
		const backT = target(gl.RGBA16F, gl.RGBA, gl.HALF_FLOAT, false, true);
		const castT = target(gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, true, false);

		/* ── Size and quality ──────────────────────────────────────── */
		let W = 1, H = 1, C = 1, small = false, level = 0, sharp = 1;
		const DPR = [1.75, 1.35, 1, 0.75];
		const resize = () => {
			W = root.clientWidth || innerWidth;
			H = canvas.clientHeight || innerHeight;
			small = W <= 900;
			C = 1.4 * Math.sqrt(W * H);
			const q = Math.min(devicePixelRatio || 1, DPR[level]);
			canvas.width = Math.round(W * q);
			canvas.height = Math.round(H * q);
			sharp = small || level > 1 ? Math.min(1, q) : Math.min(1.5, q);
			pageT.size(W * sharp, H * sharp);
			backT.size(canvas.width, canvas.height);
			castT.size(256, 256 * H / W);
		};

		/* ── The page, piece by piece ──────────────────────────────── */
		const PAPER = [13 / 255, 12 / 255, 11 / 255];
		const pieces = [];
		const near = new Set();
		const byEl = new Map();
		const io = new IntersectionObserver((list) => list.forEach((e) => {
			const it = byEl.get(e.target);
			if (!it) return;
			if (e.isIntersecting) near.add(it);
			else { near.delete(it); if (it.tex && it.kind !== 'film') { gl.deleteTexture(it.tex); it.tex = null; } }
		}), { rootMargin: '30% 5% 30% 5%' });
		const clipsOf = (el) => {
			const out = [];
			for (let n = el.parentElement; n && n !== d.body; n = n.parentElement) {
				const cs = getComputedStyle(n);
				if (cs.overflowX !== 'visible' || cs.overflowY !== 'visible') out.push([n, parseFloat(cs.borderTopLeftRadius) || 0]);
			}
			return out;
		};
		const ORDER = { solid: 0, image: 1, film: 1, shade: 2, veil: 2, row: 3, band: 3, text: 4 };
		const add = (el, kind, extra) => {
			if (byEl.has(el)) return;
			const it = Object.assign({ el, kind, under: !!el.closest('[data-hero]'), order: ORDER[kind], clips: clipsOf(el), tex: null, dirty: true }, extra);
			byEl.set(el, it);
			pieces.push(it);
			io.observe(el);
		};
		const collect = () => {
			d.querySelectorAll('.platform__link, .screens__stage, .is-style-plate, .event, .site-foot__body > .wp-block-columns').forEach((el) => {
				const c = el.matches('.platform__link, .event') ? [22, 20, 18] : el.matches('.screens__stage, .is-style-plate') ? [30, 26, 23] : null;
				if (c) add(el, 'solid', { color: [...c.map((v) => v / 255), 1] });
			});
			d.querySelectorAll('main img, .site-foot img').forEach((el) => { if (!el.closest('.svc__float, [hidden]') && (el.offsetWidth > 60 || !el.complete)) add(el, 'image'); });
			d.querySelectorAll('main video').forEach((el) => add(el, 'film'));
			d.querySelectorAll('.hero__scrim').forEach((el) => add(el, 'shade'));
			d.querySelectorAll('.page-head__scrim').forEach((el) => add(el, 'veil'));
			d.querySelectorAll('.kinetic__row').forEach((el) => add(el, 'row', { track: el.querySelector('.kinetic__track') }));
			d.querySelectorAll('.band__strip').forEach((el) => add(el, 'band', { track: el.querySelector('.band__track') }));
			const sel = 'h1,h2,h3,h4,p,li,dt,dd,figcaption,blockquote,summary,.btn,.wp-block-button__link,.card__tag,.work__more,.platform__go,.event__when,.hero__reel,.site-foot__word';
			d.querySelectorAll('main,footer').forEach((box) => box.querySelectorAll(sel).forEach((el) => {
				if (el.closest('.kinetic, .band, .sr-only, .svc__float, .consent, [hidden], form, .is-style-plate') || el.parentElement.closest(sel)) return;
				add(el, 'text');
			}));
			pieces.sort((a, b) => a.order - b.order);
		};

		const newTex = (repeat) => {
			const t = gl.createTexture();
			gl.bindTexture(gl.TEXTURE_2D, t);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, repeat ? gl.REPEAT : gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
			return t;
		};
		const upload = (it, src, repeat) => {
			if (!it.tex) it.tex = newTex(repeat);
			gl.bindTexture(gl.TEXTURE_2D, it.tex);
			gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, it.kind !== 'image' && it.kind !== 'film');
			gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, src);
		};

		/* Type: every word is drawn where the browser has laid it out. */
		let pen = d.createElement('canvas');
		let px = pen.getContext('2d');
		const STRETCH = [[56, 'ultra-condensed'], [69, 'extra-condensed'], [81, 'condensed'], [94, 'semi-condensed']];
		const setFont = (cs) => {
			const st = parseFloat(cs.fontStretch) || 100;
			const word = (STRETCH.find((x) => st <= x[0]) || [0, 'normal'])[1];
			px.font = `${cs.fontStyle} ${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
			if ('fontStretch' in px) px.fontStretch = word;
			if ('letterSpacing' in px) px.letterSpacing = cs.letterSpacing === 'normal' ? '0px' : cs.letterSpacing;
			px.textBaseline = 'alphabetic';
		};
		const shiftY = (el, stop) => {
			let y = 0;
			for (let n = el; n && n !== stop.parentElement; n = n.parentElement) if (n.hasAttribute && n.hasAttribute('data-rise')) y += new DOMMatrix(getComputedStyle(n).transform).f;
			return y;
		};
		const words = (el, box, each) => {
			const walker = d.createTreeWalker(el, NodeFilter.SHOW_TEXT);
			const range = d.createRange();
			for (let n = walker.nextNode(); n; n = walker.nextNode()) {
				const text = n.nodeValue;
				if (!text.trim()) continue;
				const host = n.parentElement;
				if (host.closest('.sr-only, svg, script, style')) continue;
				const cs = getComputedStyle(host);
				const mask = host.classList.contains('w__in') ? host.parentElement : null;
				const dy = shiftY(host, el);
				for (const m of text.matchAll(/\S+/g)) {
					range.setStart(n, m.index);
					range.setEnd(n, m.index + m[0].length);
					const r = range.getClientRects()[0];
					if (!r || !r.width) continue;
					let top = r.top - dy;
					if (mask) { const k = mask.getBoundingClientRect(), i = host.getBoundingClientRect(); top = r.top - i.top + k.top - dy; }
					each(cs.textTransform === 'uppercase' ? m[0].toUpperCase() : m[0], cs, r.left - box.left, top - box.top, r.width, r.height);
				}
			}
		};
		const drawWord = (word, cs, x, y, w, h) => {
			setFont(cs);
			const m = px.measureText(word);
			const up = m.fontBoundingBoxAscent || parseFloat(cs.fontSize) * 0.9;
			const down = m.fontBoundingBoxDescent || parseFloat(cs.fontSize) * 0.25;
			px.save();
			px.translate(x, y + up * (h / (up + down)));
			if (m.width) px.scale(w / m.width, 1);
			const line = parseFloat(cs.webkitTextStrokeWidth) || 0;
			const fill = cs.webkitTextFillColor || cs.color;
			if (!/, 0\)$/.test(fill)) { px.fillStyle = fill; px.fillText(word, 0, 0); }
			if (line) { px.lineWidth = line; px.strokeStyle = cs.webkitTextStrokeColor; px.strokeText(word, 0, 0); }
			px.restore();
		};
		const fills = (el, box) => [el, ...el.querySelectorAll('.btn, .card__tag, i, .event__when')].forEach((n) => {
			const cs = getComputedStyle(n);
			const bg = cs.backgroundColor;
			const line = parseFloat(cs.borderTopWidth) || 0;
			if (/, 0\)$|transparent/.test(bg) && !line) return;
			const r = n.getBoundingClientRect();
			px.beginPath();
			px.roundRect(r.left - box.left + 0.5, r.top - box.top + 0.5, Math.max(0, r.width - 1), Math.max(0, r.height - 1), Math.min(r.height / 2, parseFloat(cs.borderTopLeftRadius) || 0));
			if (!/, 0\)$|transparent/.test(bg)) { px.fillStyle = bg; px.fill(); }
			if (line && parseFloat(cs.borderLeftWidth)) { px.strokeStyle = cs.borderTopColor; px.lineWidth = line; px.stroke(); }
		});
		/* A picture from another domain may be shown but not read: the glass skips it. */
		const foreign = (src) => { try { return /^http/.test(src) && new URL(src).origin !== location.origin; } catch (e) { return true; } };
		const paint = (it) => {
			const { el } = it;
			if (it.kind === 'image') {
				if (!el.complete || !el.naturalWidth) return false;
				if (foreign(el.currentSrc || el.src)) { it.dead = true; return false; }
				const k = Math.min(1, (small ? 640 : 1100) / el.naturalWidth, (small ? 900 : 1400) / el.naturalHeight);
				it.nw = el.naturalWidth; it.nh = el.naturalHeight;
				pen.width = Math.max(1, Math.round(it.nw * k)); pen.height = Math.max(1, Math.round(it.nh * k));
				px.drawImage(el, 0, 0, pen.width, pen.height);
				upload(it, pen);
			} else if (it.kind === 'text') {
				const box = el.getBoundingClientRect();
				if (box.width < 2 || box.height < 2) return false;
				const pad = 14;
				const k = Math.min(small ? 1.25 : Math.max(1, sharp), 2400 / (box.width + pad * 2));
				pen.width = Math.ceil((box.width + pad * 2) * k); pen.height = Math.ceil((box.height + pad * 2) * k);
				px.setTransform(k, 0, 0, k, pad * k, pad * k);
				const dy = shiftY(el, el);
				const flat = { left: box.left, top: box.top - dy };
				fills(el, box);
				words(el, flat, drawWord);
				px.setTransform(1, 0, 0, 1, 0, 0);
				it.pad = pad;
				upload(it, pen);
			} else if (it.kind === 'veil') {
				/* A gradient from the style sheet, painted layer by layer. */
				const n = 64;
				pen.width = pen.height = n;
				const layers = getComputedStyle(el).backgroundImage.split(/,\s*(?=linear-gradient)/).filter((g) => g.startsWith('linear'));
				layers.reverse().forEach((g) => {
					const deg = /^linear-gradient\((-?[\d.]+)deg/.exec(g);
					const a = ((deg ? Number(deg[1]) : 180) * Math.PI) / 180, dx = Math.sin(a) * n / 2, dy = -Math.cos(a) * n / 2;
					const grad = px.createLinearGradient(n / 2 - dx, n / 2 - dy, n / 2 + dx, n / 2 + dy);
					const stops = [...g.matchAll(/(rgba?\([^)]*\))\s*([\d.]+%)?/g)];
					stops.forEach((s, i) => grad.addColorStop(clamp(s[2] ? parseFloat(s[2]) / 100 : i / Math.max(1, stops.length - 1)), s[1]));
					px.fillStyle = grad;
					px.fillRect(0, 0, n, n);
				});
				upload(it, pen);
			} else if (it.kind === 'row' || it.kind === 'band') {
				/* One phrase and its separator, repeated by the shader. */
				const t = it.track;
				const kids = [...t.children];
				const step = it.kind === 'row' ? 2 : kids.length / 2;
				if (kids.length <= step) return false;
				const a = kids[0].getBoundingClientRect(), b = kids[step].getBoundingClientRect(), row = t.getBoundingClientRect();
				it.period = b.left - a.left;
				if (it.period < 10) return false;
				const turned = it.kind === 'band';
				const h = turned ? t.offsetHeight : row.height;
				const k = Math.min(Math.max(1, sharp), 4096 / it.period);
				pen.width = Math.ceil(it.period * k); pen.height = Math.ceil(h * k);
				if (turned) { px.fillStyle = 'rgb(243,112,33)'; px.fillRect(0, 0, pen.width, pen.height); }
				px.setTransform(k, 0, 0, k, 0, 0);
				const ref = { left: a.left, top: row.top };
				kids.slice(0, step).forEach((n) => words(n, turned ? { left: a.left, top: n.getBoundingClientRect().top - n.offsetTop } : ref, drawWord));
				px.setTransform(1, 0, 0, 1, 0, 0);
				upload(it, pen, true);
			}
			it.dirty = false;
			return true;
		};

		const rectOf = (it) => {
			const r = it.el.getBoundingClientRect();
			let l = -1e4, t = -1e4, R = 1e5, b = 1e5, rad = 0;
			for (const [n, q] of it.clips) {
				const c = n.getBoundingClientRect();
				if (c.left > l) l = c.left;
				if (c.top > t) t = c.top;
				if (c.right < R) R = c.right;
				if (c.bottom < b) b = c.bottom;
				if (q && !rad) rad = q;
			}
			return { r, clip: [l, t, R, b], rad };
		};

		const drawPage = (B) => {
			gl.bindFramebuffer(gl.FRAMEBUFFER, pageT.fb);
			gl.viewport(0, 0, pageT.w, pageT.h);
			gl.disable(gl.DEPTH_TEST);
			gl.disable(gl.CULL_FACE);
			gl.clearColor(PAPER[0], PAPER[1], PAPER[2], 1);
			gl.clear(gl.COLOR_BUFFER_BIT);
			gl.enable(gl.BLEND);
			gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
			gl.useProgram(quadP.p);
			gl.bindVertexArray(quadVao);
			const { u } = quadP;
			gl.uniform2f(u.V, W, H);
			gl.uniform1i(u.t, 0);
			gl.activeTexture(gl.TEXTURE0);
			gl.bindTexture(gl.TEXTURE_2D, null);
			let budget = 2;
			/* Where the page has slid up over the held first screen. */
			const lid = root.classList.contains('has-hold') && d.querySelector('.band');
			const cover = lid ? lid.getBoundingClientRect().top + lid.offsetHeight / 2 : 1e5;
			for (const it of pieces) {
				if (it.dead || !near.has(it)) continue;
				const { r, clip, rad } = rectOf(it);
				if (r.width < 2 || r.right < B[0] || r.left > B[2] || r.bottom < B[1] || r.top > B[3]) continue;
				if (it.under) { if (r.top > cover) continue; clip[3] = Math.min(clip[3], cover); }
				let al = 1;
				try {
				if (it.kind === 'film') {
					if (foreign(it.el.currentSrc)) { it.dead = true; continue; }
					if (it.el.classList.contains('hero__clip')) al = Number(getComputedStyle(it.el).opacity);
					if (al < 0.01) continue;
					const ready = it.el.readyState >= 2 && it.el.videoWidth;
					if (ready) { it.nw = it.el.videoWidth; it.nh = it.el.videoHeight; if (!it.tex || it.at !== it.el.currentTime) { upload(it, it.el); it.at = it.el.currentTime; } } else if (!it.tex) {
						if (it.el.poster && !it.still) { it.still = new Image(); it.still.src = it.el.poster; }
						if (!it.still || !it.still.complete || !it.still.naturalWidth) continue;
						it.nw = it.still.naturalWidth; it.nh = it.still.naturalHeight;
						upload(it, it.still);
					}
				} else if (ORDER[it.kind] && it.kind !== 'shade' && (it.dirty || !it.tex)) {
					if (!budget) continue;
					budget--;
					if (!paint(it)) continue;
				}
				} catch (e) {
					/* The browser refused to hand over this piece: leave it out and start with a clean canvas. */
					it.dead = true;
					pen = d.createElement('canvas');
					px = pen.getContext('2d');
					continue;
				}
				if (it.kind === 'image') { const v = it.el.closest('[data-reveal]'); if (v && !v.classList.contains('is-in')) continue; }
				if (it.kind === 'text') { const v = it.el.closest('[data-rise], .hero__inner'); if (v) al = Number(getComputedStyle(v).opacity); if (al < 0.02) continue; }
				let x = r.left + r.width / 2, y = r.top + r.height / 2, w = r.width, h = r.height, ang = 0, uv = [0, 0, 1, 1], m = 1;
				if (it.kind === 'solid') { m = 0; gl.uniform4f(u.col, ...it.color); } else if (it.kind === 'shade') { m = 3; gl.uniform4f(u.col, PAPER[0], PAPER[1], PAPER[2], 1); } else if (it.kind === 'veil') { m = 2; } else if (it.kind === 'text') {
					m = 2;
					w += it.pad * 2; h += it.pad * 2;
				} else if (it.kind === 'row') {
					m = 2;
					const t = it.track.getBoundingClientRect();
					const f = it.track.firstElementChild.getBoundingClientRect().left;
					uv = [(r.left - f) / it.period, 0, r.width / it.period, 1];
					y = t.top + t.height / 2; h = t.height;
					clip[1] = Math.max(clip[1], r.top); clip[3] = Math.min(clip[3], r.bottom);
				} else if (it.kind === 'band') {
					m = 2; ang = -0.0244;
					w = it.el.offsetWidth; h = it.track.offsetHeight;
					const f = it.track.firstElementChild.getBoundingClientRect().left;
					uv = [(x - w / 2 - f) / it.period, 0, w / it.period, 1];
				} else if (it.nw) {
					const fit = it.fit || (it.fit = getComputedStyle(it.el).objectFit);
					if (fit === 'cover') { const a = w / h, n = it.nw / it.nh; uv = a > n ? [0, (1 - n / a) / 2, 1, n / a] : [(1 - a / n) / 2, 0, a / n, 1]; }
				}
				gl.uniform1i(u.m, m);
				gl.uniform4f(u.r, x, y, w, h);
				gl.uniform1f(u.ang, ang);
				gl.uniform4f(u.uvr, ...uv);
				gl.uniform4f(u.clip, ...clip);
				gl.uniform1f(u.rad, Math.min(rad, 24));
				gl.uniform1f(u.al, al);
				if (it.tex) gl.bindTexture(gl.TEXTURE_2D, it.tex);
				gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
			}
			gl.disable(gl.BLEND);
			gl.bindTexture(gl.TEXTURE_2D, pageT.tex);
			gl.generateMipmap(gl.TEXTURE_2D);
		};

		/* ── Where the mark is ─────────────────────────────────────────
		 * A pose for each letter: x, y (in the window), width of the whole mark,
		 * turn around x, y, z, 1 = held together by the mark / 0 = on its own,
		 * lift towards the reader. Stations hold a pose over a stretch of scroll.
		 */
		const one = (x, y, w, rx = 0, ry = 0, rz = 0, lift = 0) => [[x, y, w, rx, ry, rz, 1, lift], [x, y, w, rx, ry, rz, 1, lift]];
		const two = (a, k) => [[...a, 0, 0], [...k, 0, 0]];
		let stations = [];
		const plan = () => {
			const Y = scrollY;
			const list = [];
			const q = (s) => d.querySelector(s);
			const at = (el, f, o = {}) => {
				const r = el.getBoundingClientRect();
				const top = r.top + Y, end = r.bottom + Y;
				const a = o.a ?? top - H * (o.from ?? 0.6), b = Math.max(a, o.b ?? end - H * (o.to ?? 0.5));
				list.push({ a, b, f, jump: o.jump });
			};
			const mid = (el) => { const r = el.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2, r.width, r.height, r.left, r.top, r.bottom]; };
			/* The large heading of a section, or the nearest one above an element. */
			const heads = [...d.querySelectorAll('main .is-style-display, main .is-style-display-xl')];
			const title = (el) => heads.find((h) => el.contains(h)) || heads.filter((h) => h.compareDocumentPosition(el) & 4).pop() || el;
			const m = small;

			const hero = q('[data-hero]');
			const home = (s) => (hero ? q(s) : null);
			if (hero) {
				const pin = ST.getById('ak-hero');
				const from = pin ? pin.start : 0;
				const end = pin && root.classList.contains('has-hold') ? pin.end - H : from + hero.offsetHeight * 0.7;
				const line = hero.querySelectorAll('.kinetic__row')[1];
				const rise = line ? (line.getBoundingClientRect().top + Y + line.offsetHeight / 2 - from + (m ? 0.05 * W : 0)) / H : 0.43;
				list.push({ a: from, b: end, f: (t) => { const k = t * t; return one(mix(m ? 0.52 : 0.685, m ? 0.5 : 0.53, ease(t)) * W, mix(rise, 0.5, ease(t)) * H, (m ? 0.84 : 0.45) * W, 0.06 + k * 0.5, -0.42 + t * 1.25, k * 0.3, k * C * 1.02); } });
			}
			const say = home('.is-style-statement');
			if (say) {
				if (hero) list.push({ a: list[0].b + 1, b: list[0].b + 2, jump: true, f: () => one(W * 1.5, H * 0.75, (m ? 0.6 : 0.36) * W, 0.4, -2.4, 0.3) });
				at(say, (t) => { const s = mid(say); const h = m && mid(title(say)); return m ? one(0.82 * W, h[5] + 0.01 * H, 0.38 * W, 0.08, mix(-0.5, 0.5, t)) : one(0.785 * W, mid(title(say))[1], 0.35 * W, 0.08, mix(-0.6, 0.6, t)); }, { from: 0.35, to: 0.62 });
			}
			const svc = home('.ak-services');
			if (svc) at(title(svc), (t) => { const s = mid(title(svc)); return one((m ? 0.8 : 0.77) * W, m ? s[5] + 0.03 * H : s[1] + 0.01 * H, (m ? 0.38 : 0.31) * W, 0.1, TAU + mix(-0.6, 0.9, t)); }, { from: 0.72, to: 0 });
			/* The letters part and travel down the outer edges, from picture to picture. */
			const sites = home('.card-grid--3');
			if (sites) {
				const media = [...sites.querySelectorAll('.card__media, .screens__stage')].filter((n) => !n.parentElement.closest('.card__media, .screens__stage'));
				const cols = m ? 2 : 3;
				const left = media.filter((_n, i) => i % cols === 0), right = media.filter((_n, i) => i % cols === cols - 1);
				const along = (set, side) => {
					/* Each letter hops to the next picture as that one rises into the window. */
					let i = 0;
					while (i < set.length - 1 && mid(set[i + 1])[1] < 0.62 * H) i++;
					const a = mid(set[i]), b = mid(set[Math.min(set.length - 1, i + 1)]), e = b[1] === a[1] ? 0 : ease((0.94 * H - b[1]) / (0.32 * H));
					return [side < 0 ? a[4] + a[2] * 0.1 : a[4] + a[2] * 0.93, mix(a[5] + a[3] * 0.3, b[5] + b[3] * 0.3, e)];
				};
				if (left.length && right.length) at(sites, (t) => {
					const w = (m ? 0.58 : 0.27) * W, a = along(left, -1), k = along(right, 1);
					return two([a[0], a[1], w, mix(0.35, -0.2, t), 2 * TAU + mix(-0.6, 0.5, t), 0.14], [k[0], k[1], w * 1.1, mix(-0.25, 0.3, t), 2 * TAU + mix(0.6, -0.5, t), -0.12]);
				}, { from: 0.6, to: 0.75 });
			}
			const rail = home('[data-rail]');
			if (rail) {
				const pin = ST.getById('ak-rail');
				const turn = (t) => 3 * TAU - 0.62 + t * 1.24 + TAU * ease((t - 0.3) / 0.4);
				at(rail, (t) => { const s = mid(rail); return one(0.5 * W, m ? s[5] + 0.8 * W : 0.47 * H, (m ? 0.8 : 0.44) * W, 0.1 - 0.2 * t, turn(t), mix(-0.06, 0.06, t)); }, pin ? { a: pin.start - 0.05 * H, b: pin.end + 0.05 * H } : {});
			}
			const steps = home('ol.is-style-steps-row');
			if (steps) at(steps, (t) => { const s = mid(title(steps)); return one((m ? 0.8 : 0.8) * W, m ? s[5] - 0.02 * H : s[1], (m ? 0.36 : 0.27) * W, 0.05, 5 * TAU + mix(-0.6, 0.6, t)); }, { from: 0.75, to: 0.45 });
			const plats = hero ? [...d.querySelectorAll('.platforms__big .platform__media')] : [];
			if (plats.length > 1) at(plats[0].closest('.platforms__big'), (t) => { const a = mid(plats[0]), b = mid(plats[1]); const w = a[2] * (m ? 0.8 : 0.84); return two([a[0], a[1] + (0.5 - t) * a[3] * 0.24, w, 0.1, 6 * TAU + mix(-0.75, 0.5, t), 0], [b[0], b[1] + (0.5 - t) * b[3] * 0.24, w * 1.08, -0.1, 6 * TAU + mix(0.75, -0.5, t), 0]); }, { from: 0.55, to: 0.75 });
			const ev = home('.event__media');
			if (ev) at(ev, (t) => { const s = mid(ev); return one(s[0], s[1] + s[3] * 0.2, s[2] * 0.96, 0.08, 7 * TAU + mix(-0.7, 0.5, t), 0.02); }, { from: 0.5, to: 0.6 });
			const fnd = [...d.querySelectorAll('.is-style-founder .is-style-plate')];
			if (fnd.length > 1) at(fnd[0], (t) => { const a = mid(fnd[0]), b = mid(fnd[1]); const w = Math.min(a[3] * 1.32, a[2] * 1.2); return two([a[0], a[1], w, 0.04, 8 * TAU + mix(-0.5, 0.42, t), 0], [b[0], b[1], w * 1.1, 0.04, 8 * TAU + mix(0.5, -0.42, t), 0]); }, { from: 0.7, to: 0.3 });
			const posts = home('.post-grid');
			if (posts) at(posts, (t) => { const s = mid(title(posts)); return one((m ? 0.82 : 0.8) * W, m ? s[5] - 0.02 * H : s[1], (m ? 0.34 : 0.28) * W, 0.05, 9 * TAU + mix(-0.6, 0.5, t)); }, { from: 0.85, to: 0.6 });
			const brief = home('.ak-brief');
			if (brief) { const col = brief.closest('.wp-block-columns')?.firstElementChild; if (col && col !== brief.closest('.wp-block-column')) at(brief, (t) => { const s = mid(col.lastElementChild); return m ? one(0.8 * W, mid(col)[5], 0.32 * W, 0.05, 10 * TAU + mix(-0.5, 0.5, t)) : one(s[4] + 0.12 * W, s[6] + 0.11 * W, 0.22 * W, 0.06, 10 * TAU + mix(-0.55, 0.4, t)); }, { from: 0.5, to: 0.7 }); }
			const foot = q('.site-foot__body .is-style-display-xl');
			if (foot) at(foot, (t) => { const s = mid(foot); return one((m ? 0.8 : 0.745) * W, m ? s[6] + 0.01 * H : s[1], (m ? 0.4 : 0.36) * W, 0.05, 11 * TAU + mix(-0.5, -0.1, t)); }, { from: 0.55, b: root.scrollHeight - H });
			/* On other pages the mark rests beside the page title. */
			if (!hero) {
				const h = q('.page-head__title, .page-head h1, main h1');
				if (h) list.unshift({ a: 0, b: H * 0.3, f: (t) => { const s = mid(h); return one(0.8 * W, m ? Math.max(0.16 * H, s[5] - 0.13 * W) : clamp(s[5] + s[3] * 0.4, 0.2 * H, 0.6 * H), (m ? 0.36 : 0.3) * W, 0.06, mix(-0.5, 0.3, t)); } }, { a: H * 0.9, b: H * 0.9 + 1, f: () => one(W * 1.4, H * 0.2, 0.3 * W, 0.3, 2) });
			}
			list.sort((a, b) => a.a - b.a);
			const gap = H * 0.3;
			for (let i = 1; i < list.length; i++) {
				if (list[i].jump) continue;
				const p = list[i - 1], n = list[i];
				if (n.a - p.b < gap && !p.jump) { const c = (n.a + p.b) / 2; p.b = Math.max(p.a, c - gap / 2); n.a = Math.max(p.b + 1, c + gap / 2); n.b = Math.max(n.a, n.b); }
			}
			stations = list;
		};
		let side = -1;
		const pose = (y) => {
			let i = stations.length - 1;
			while (i > 0 && stations[i].a > y) i--;
			const s = stations[i];
			if (!s) return null;
			const t = clamp((y - s.a) / (s.b - s.a || 1));
			const now = s.f(t);
			const n = stations[i + 1];
			const cut = stations.filter((x) => x.jump && x.a <= y).length;
			let jumped = cut !== side;
			side = cut;
			if (!n || n.jump || y <= s.b) return { p: now, jumped };
			const k = (y - s.b) / (n.a - s.b || 1);
			const to = n.f(0);
			/* The K follows the A by a breath, and both swing towards the reader on the way. */
			const p = now.map((a, j) => { const e = ease(clamp(j ? k * 1.16 - 0.16 : k * 1.16)); const o = a.map((v, c) => mix(v, to[j][c], e)); const arc = Math.sin(Math.PI * e); o[7] += arc * 0.16 * C; o[3] += arc * (j ? -0.5 : 0.5); o[5] += arc * (j ? 0.16 : -0.16); return o; });
			return { p, jumped };
		};

		/* ── Movement ──────────────────────────────────────────────── */
		let mx = 0, my = 0, tx = 0, ty = 0, spin = 0, spinV = 0, lastX = 0, time = 0, born = 0, lastY = scrollY, vel = 0;
		addEventListener('pointermove', (e) => {
			if (e.pointerType === 'touch') return;
			tx = (e.clientX / W) * 2 - 1;
			ty = (e.clientY / H) * 2 - 1;
			const L = letters.find((l) => l.on && e.clientX > l.box[0] && e.clientX < l.box[2] && e.clientY > l.box[1] && e.clientY < l.box[3]);
			if (L) spinV += clamp((e.clientX - lastX) * 0.0011, -0.05, 0.05);
			lastX = e.clientX;
		}, { passive: true });
		const now = [new Array(8).fill(0), new Array(8).fill(0)];
		const euler = (R, x, y, z) => {
			const cx = Math.cos(x), sx = Math.sin(x), cy = Math.cos(y), sy = Math.sin(y), cz = Math.cos(z), sz = Math.sin(z);
			/* Z · X · Y, column-major */
			R[0] = cz * cy - sz * sx * sy; R[1] = sz * cy + cz * sx * sy; R[2] = -cx * sy;
			R[3] = -sz * cx; R[4] = cz * cx; R[5] = sx;
			R[6] = cz * sy + sz * sx * cy; R[7] = sz * sy - cz * sx * cy; R[8] = cx * cy;
		};
		const place = (dt) => {
			const y = scrollY;
			vel += (((y - lastY) / Math.max(dt, 0.001)) / H - vel) * Math.min(1, dt * 8);
			lastY = y;
			const got = pose(y);
			if (!got) return false;
			mx += (tx - mx) * Math.min(1, dt * 3.5);
			my += (ty - my) * Math.min(1, dt * 3.5);
			spinV *= Math.exp(-dt * 2.4);
			spin += spinV * dt * 60;
			spin -= Math.round(spin / TAU) * TAU * Math.min(1, dt * 0.0);
			spin += (Math.round(spin / TAU) * TAU - spin) * Math.min(1, dt * 1.1);
			born = Math.min(1, born + dt / 1.9);
			let any = false;
			letters.forEach((L, j) => {
				const to = got.p[j], c = now[j];
				const k = got.jumped || !born ? 1 : 1 - Math.exp(-dt * (j ? 9 : 13));
				for (let i = 0; i < 8; i++) c[i] += (to[i] - c[i]) * k;
				/* Arrival: the letters come in from either side and lock. */
				const e = 1 - (1 - born) ** 4;
				const out = 1 - e;
				const w = c[2];
				const sway = Math.sin(time * 0.55 + j * 0.35);
				const rx = c[3] + my * 0.16 + Math.sin(time * 0.43 + j) * 0.035 + clamp(vel, -3, 3) * 0.07 + out * (j ? -1.4 : 1.4);
				const ry = c[4] + mx * 0.3 + sway * 0.075 + spin + out * (j ? 2.6 : -2.6);
				const rz = c[5] + clamp(vel, -3, 3) * (j ? 0.018 : -0.018) + out * (j ? 0.6 : -0.6);
				const z = 0.3 * w;
				const g = (C - z) / C;
				const s = w * g;
				euler(L.R, rx, ry, rz);
				const h = L.home, o = c[6] * s;
				const ox = h[0] * o, oy = h[1] * o, R = L.R;
				L.s = s;
				L.c[0] = (c[0] - W / 2) * g + R[0] * ox + R[3] * oy + out * (j ? 0.9 : -0.9) * W;
				L.c[1] = -(c[1] + Math.sin(time * 0.7 + j * 0.5) * H * 0.006 - H / 2) * g + R[1] * ox + R[4] * oy;
				L.c[2] = z + c[7] + R[2] * ox + R[5] * oy + out * C * 0.35;
				const q = C - L.c[2];
				const rad = s * 0.5 * Math.hypot(L.size[0], L.size[1], L.size[2]);
				L.show = clamp((q - C * 0.05) / (C * 0.12));
				if (q < C * 0.06) { L.on = false; L.box = [0, 0, 0, 0]; return; }
				const f = C / Math.max(q - rad * 0.6, C * 0.05), X = W / 2 + L.c[0] * C / q, Yy = H / 2 - L.c[1] * C / q;
				L.box = [X - rad * f, Yy - rad * f, X + rad * f, Yy + rad * f];
				L.on = L.box[2] > 0 && L.box[0] < W && L.box[3] > 0 && L.box[1] < H;
				any = any || L.on;
			});
			return any;
		};

		const mesh = (prog, flat) => {
			const { u } = prog;
			gl.uniform2f(u.V, W, H);
			gl.uniform1f(u.C, C);
			gl.uniform1f(u.flatten, flat ? 1 : 0);
			/* Far letter first, so its light is seen through the near one's edge. */
			[...letters].sort((a, b) => a.c[2] - b.c[2]).forEach((L) => {
				if (!L.on) return;
				gl.uniformMatrix3fv(u.R, false, L.R);
				gl.uniform3f(u.c, L.c[0], L.c[1], L.c[2]);
				gl.uniform1f(u.s, L.s);
				if (u.show) gl.uniform1f(u.show, L.show);
				gl.bindVertexArray(L.vao);
				gl.drawElements(gl.TRIANGLES, L.n, gl.UNSIGNED_SHORT, 0);
			});
		};

		let blank = true;
		const draw = (light) => {
			const on = letters.filter((l) => l.on);
			const reach = Math.max(...on.map((l) => l.s)) * 0.55;
			const B = [Math.min(...on.map((l) => l.box[0])) - reach, Math.min(...on.map((l) => l.box[1])) - reach, Math.max(...on.map((l) => l.box[2])) + reach, Math.max(...on.map((l) => l.box[3])) + reach];
			drawPage(B);

			gl.bindFramebuffer(gl.FRAMEBUFFER, castT.fb);
			gl.viewport(0, 0, castT.w, castT.h);
			gl.clearColor(0, 0, 0, 0);
			gl.clear(gl.COLOR_BUFFER_BIT);
			gl.useProgram(flatP.p);
			mesh(flatP, true);
			gl.bindTexture(gl.TEXTURE_2D, castT.tex);
			gl.generateMipmap(gl.TEXTURE_2D);

			gl.enable(gl.DEPTH_TEST);
			gl.enable(gl.CULL_FACE);
			gl.bindFramebuffer(gl.FRAMEBUFFER, backT.fb);
			gl.viewport(0, 0, backT.w, backT.h);
			gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
			gl.cullFace(gl.FRONT);
			gl.useProgram(backP.p);
			mesh(backP);

			gl.bindFramebuffer(gl.FRAMEBUFFER, null);
			gl.viewport(0, 0, canvas.width, canvas.height);
			gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
			gl.disable(gl.DEPTH_TEST);
			gl.disable(gl.CULL_FACE);
			gl.useProgram(castP.p);
			gl.bindVertexArray(quadVao);
			gl.uniform2f(castP.u.V, W, H);
			gl.uniform4f(castP.u.r, W / 2, H / 2, W, H);
			gl.uniform1f(castP.u.ang, 0);
			gl.uniform1f(castP.u.al, born * Math.min(...on.map((l) => l.show)));
			gl.activeTexture(gl.TEXTURE0);
			gl.bindTexture(gl.TEXTURE_2D, castT.tex);
			gl.uniform1i(castP.u.t, 0);
			gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);

			gl.enable(gl.DEPTH_TEST);
			gl.enable(gl.CULL_FACE);
			gl.cullFace(gl.BACK);
			gl.enable(gl.BLEND);
			gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
			gl.useProgram(frontP.p);
			gl.activeTexture(gl.TEXTURE0);
			gl.bindTexture(gl.TEXTURE_2D, pageT.tex);
			gl.uniform1i(frontP.u.page, 0);
			gl.activeTexture(gl.TEXTURE1);
			gl.bindTexture(gl.TEXTURE_2D, backT.tex);
			gl.uniform1i(frontP.u.back, 1);
			gl.activeTexture(gl.TEXTURE0);
			gl.uniform2f(frontP.u.px, backT.w / canvas.width, backT.h / canvas.height);
			gl.uniform1f(frontP.u.time, time);
			gl.uniform1f(frontP.u.light, light);
			gl.uniform1i(frontP.u.taps, small || level > 1 ? 5 : 9);
			mesh(frontP);
			gl.disable(gl.BLEND);
			blank = false;
		};

		let slow = [], ready = false, held = false;
		const tick = (_t, ms) => {
			if (!ready || held || d.hidden) return;
			const dt = Math.min(0.05, ms / 1000);
			time += dt;
			if (place(dt)) draw(time * 0.05 + scrollY / H * 0.55 + mx * 0.35);
			else if (!blank) {
				gl.bindFramebuffer(gl.FRAMEBUFFER, null);
				gl.clearColor(0, 0, 0, 0);
				gl.clear(gl.COLOR_BUFFER_BIT);
				blank = true;
			}
			if (!blank && ms < 300) slow.push(ms);
			if (slow.length > 70) {
				const m = slow.sort((a, b) => a - b)[35];
				slow = [];
				if (window.akGlassKeep) return;
				/* Too slow: draw fewer pixels; if that is still not enough, leave the page as plain HTML. */
				if (m > 24 && level < DPR.length - 1) { level++; resize(); } else if (m > 45) stop();
			}
		};

		const stop = () => { ready = false; gsap.ticker.remove(tick); canvas.remove(); root.classList.remove('has-glass'); };
		canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); stop(); });
		(d.fonts ? d.fonts.ready : Promise.resolve()).then(() => {
			d.body.appendChild(canvas);
			root.classList.add('has-glass');
			resize();
			collect();
			ST.addEventListener('refresh', () => { plan(); pieces.forEach((p) => { p.dirty = true; }); });
			ST.refresh();
			plan();
			let wait;
			addEventListener('resize', () => { clearTimeout(wait); wait = setTimeout(() => { resize(); plan(); }, 120); });
			ready = true;
			gsap.ticker.add(tick);
			window.akGlass = { plan, pose: () => now, letters, hold: (v) => { held = v; }, settle: () => { born = 1; side = -2; mx = tx; my = ty; vel = 0; }, get level() { return level; } };
		});
	};

	const later = () => ('requestIdleCallback' in window ? requestIdleCallback(boot, { timeout: 700 }) : setTimeout(boot, 120));
	let begun = false;
	const begin = () => { if (!begun) { begun = true; later(); } };
	if (d.readyState === 'complete') begin();
	else { addEventListener('load', begin); setTimeout(begin, 2600); }
})();
