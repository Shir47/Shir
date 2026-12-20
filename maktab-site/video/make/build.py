import json,subprocess,wave,os,sys
exec(open('script.py').read())
parts=[['p1','How to join',P1],['p2','How to use the student app',P2]]
json.dump(parts,open('parts.json','w'))
meta={**json.load(open('meta1.json')),**json.load(open('meta2.json'))}
from kokoro_onnx import Kokoro
import soundfile as sf
v=Kokoro('../tts/kokoro-v1.0.onnx','../tts/voices-v1.0.bin')
def run(a): subprocess.run(a,check=True)
subprocess.Popen(['python3','-m','http.server','8097'],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL); import time; time.sleep(1)
run(['node','slides.js'])
from PIL import Image,ImageDraw
d=Image.new('RGBA',(120,120),(0,0,0,0));g=ImageDraw.Draw(d);g.ellipse((8,8,112,112),fill=(255,255,255,150),outline=(245,197,66,255),width=8);g.ellipse((44,44,76,76),fill=(245,197,66,255));d.save('dot.png')
r=Image.new('RGBA',(240,240),(0,0,0,0));g=ImageDraw.Draw(r);g.ellipse((6,6,234,234),outline=(245,197,66,200),width=10);r.save('rip.png')
for name,head,L in parts:
    clips=[];wavs=[]
    for i,(k,t,c,say) in enumerate(L):
        w=f'{name}-{i:02d}.wav'
        s_,sr_=v.create(say,voice='af_heart',speed=0.94,lang='en-us'); sf.write(w,s_,sr_,subtype='PCM_16')
        with wave.open(w) as f: dur=f.getnframes()/f.getframerate()
        D=round(max(4.0,dur+1.5),2); png=f'{name}-{i:02d}.png'; out=f'{name}-{i:02d}.mp4'
        pt=meta.get(k)
        fade=f'fade=t=in:st=0:d=0.3,fade=t=out:st={D-0.3}:d=0.3'
        if pt:
            tx=222+pt[0]*1.6308; ty=466+pt[1]*1.6308
            e="(st(0,clip((t-0.7)/1.0,0,1));ld(0)*ld(0)*(3-2*ld(0)))"
            fc=(f"[0:v][1:v]overlay=x='900+({tx}-900)*{e}-60':y='1800+({ty}-1800)*{e}-60+if(between(t,1.7,1.9),8,0)':enable='gte(t,0.5)'[a];"
                f"[a][2:v]overlay=x={tx-120}:y={ty-120}:enable='between(t,1.75,2.15)+between(t,{D/2+1:.2f},{D/2+1.4:.2f})'[b];[b]{fade},format=yuv420p[v]")
            cmd=['ffmpeg','-y','-loglevel','error','-loop','1','-t',str(D),'-i',png,'-loop','1','-t',str(D),'-i','dot.png','-loop','1','-t',str(D),'-i','rip.png','-filter_complex',fc,'-map','[v]']
        else:
            cmd=['ffmpeg','-y','-loglevel','error','-loop','1','-t',str(D),'-i',png,'-vf',fade+',format=yuv420p']
        run(cmd+['-r','30','-c:v','libx264','-crf','20','-preset','veryfast',out])
        wp=f'{name}-{i:02d}p.wav'
        run(['ffmpeg','-y','-loglevel','error','-i',w,'-af',f'adelay=500:all=1,apad=whole_dur={D},atrim=0:{D},aresample=44100','-ac','2',wp])
        clips.append(out);wavs.append(wp)
    open('v.txt','w').write(''.join(f"file '{c}'\n" for c in clips));open('a.txt','w').write(''.join(f"file '{c}'\n" for c in wavs))
    run(['ffmpeg','-y','-loglevel','error','-f','concat','-i','v.txt','-c','copy','v.mp4']);run(['ffmpeg','-y','-loglevel','error','-f','concat','-i','a.txt','-c','copy','a.wav'])
    run(['ffmpeg','-y','-loglevel','error','-i','v.mp4','-i','a.wav','-c:v','copy','-c:a','aac','-b:a','128k','-shortest','-movflags','+faststart',name+'.mp4'])
    print(name,subprocess.run(['ffprobe','-v','error','-show_entries','format=duration,size','-of','default=nw=1',name+'.mp4'],capture_output=True,text=True).stdout)
os.system("pkill -f 'http.server 8097'")
