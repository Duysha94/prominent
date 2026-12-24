// The shots of the Instagram films as frames: every source frame plays at 25 a second, so 30-frame footage runs a little slower and stays smooth.
const fs=require('fs'),{spawn}=require('child_process'),path=require('path');const R=path.join(__dirname,'..');global.window={};require('./films.js');
const M=process.env.AK_MEDIA||'/home/user/prominent/wordpress/ak-launch-content/seed/media';
const SRC={c8:[R+'/src/8th-lfd-c.mp4','',1],s8:[R+'/src/12141.mp4','eq=contrast=1.08:saturation=1.12:brightness=0.03,',1],s7:[R+'/src/port7.mov','eq=contrast=1.05:brightness=0.035,',1],wb:[M+'/lfd-westminster-film.mp4','',0],r7:[M+'/lfd-s7-campaign-film.mp4','',0],of:[M+'/ofd-s31-campaign-film.mp4','',0]};
const all=new Map();for(const f of window.FILMS)for(const s of f.scenes)if(['film','tri','mid'].includes(s[1]))for(const q of s[2].flat()){if(q.startsWith('photo:'))continue;const[a,n]=q.split(':');all.set(a,Math.max(+n,all.get(a)||0))}
const jobs=[...all].filter(([a,n])=>{const d=`${R}/igf/${a.replace('@','_')}`;return!(fs.existsSync(d)&&fs.readdirSync(d).length>=n)});console.log('shots',all.size,'to do',jobs.length);
const run=async()=>{for(let j;j=jobs.shift();){const[a,n]=j,[k,t]=a.split('@'),[f,eq,v]=SRC[k],d=`${R}/igf/${k}_${t}`;fs.rmSync(d,{recursive:true,force:true});fs.mkdirSync(d,{recursive:true});
 await new Promise(r=>spawn('ffmpeg',['-v','error','-y','-ss',t,'-i',f,'-an','-fps_mode','passthrough','-frames:v',n,'-vf',eq+`scale=${v?'1080:1920':'1920:1080'}:flags=lanczos:out_color_matrix=bt601:out_range=pc`,'-q:v','2','-start_number','0',d+'/%04d.jpg'],{stdio:'inherit'}).on('close',r));if(fs.readdirSync(d).length<n)console.log('short',a,n)}};
Promise.all([0,1,2,3].map(run));
