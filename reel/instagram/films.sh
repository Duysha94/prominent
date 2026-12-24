#!/bin/bash
# films.sh ID… — render the films, then save each as an MP4 for Instagram and a cover
cd "$(dirname "$0")/.."; export NODE_PATH=$(npm root -g)
for id in "$@"; do d=igr/$id; rm -rf $d; node ig/render.cjs $d $id 0 0 || exit 1
ffmpeg -v error -y -framerate 25 -pattern_type glob -i "$d/*.jpg" -vf "scale=out_color_matrix=bt709:out_range=tv,format=yuv420p" -c:v libx264 -preset medium -crf 18 -profile:v high -maxrate 14M -bufsize 20M -colorspace bt709 -color_primaries bt709 -color_trc bt709 -movflags +faststart igout/$id.mp4
c=$(node -e "global.window={};require('./ig/films.js');console.log(String(window.FILMS.find(f=>f.id=='$id').cover).padStart(4,'0'))"); cp $d/${id:0:2}-$c.jpg igout/$id-cover.jpg; ls $d | wc -l; rm -rf $d; echo "done $id $(date +%T)"; done
