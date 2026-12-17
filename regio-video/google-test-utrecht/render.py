import json, subprocess
D="/home/user/Claude/regio-video/google-test-utrecht"; S=D+"/src"; T="/tmp/claude-0/s/220402961104/scratchpad/gt"
shots=[("1_street",0,8.4,"in"),("2_phone",8.4,22.0,"in"),("4_laptop",22.0,30.0,"out"),("3_fitters",30.0,38.7,"in"),("5_map",38.7,44.0,"in")]
FPS=30; parts=[]
for n,a,b,mode in shots:
    fr=round((b-a)*FPS); z0,z1=(1.0,1.14) if mode=="in" else (1.14,1.0)
    zexpr=f"{z0}+({z1}-{z0})*on/{fr}"
    vf=(f"scale=2160:3840:force_original_aspect_ratio=increase,crop=2160:3840,"
        f"zoompan=z='{zexpr}':x='iw/2-iw/zoom/2':y='ih/2-ih/zoom/2':d={fr}:s=1080x1920:fps={FPS},"
        + ("eq=brightness=-0.06:saturation=1.05," if n!="5_map" else "") + "format=yuv420p")
    o=f"{T}/{n}.mp4"; parts.append(o)
    subprocess.run(["ffmpeg","-v","error","-y","-loop","1","-i",f"{S}/{n}.png","-vf",vf,"-frames:v",str(fr),"-c:v","libx264","-preset","fast","-crf","16",o],check=True)
open(f"{T}/list.txt","w").write("".join(f"file '{p}'\n" for p in parts))
subprocess.run(["ffmpeg","-v","error","-y","-f","concat","-safe","0","-i",f"{T}/list.txt","-c","copy",f"{T}/bg.mp4"],check=True)
ov=json.load(open(f"{T}/ov/ov.json"))
args=["ffmpeg","-v","error","-y","-i",f"{T}/bg.mp4","-i",f"{S}/vo.wav"]
for p,_,_ in ov: args+=["-i",p]
fc=[];last="0:v"
for i,(p,a,b) in enumerate(ov):
    fc.append(f"[{last}][{i+2}:v]overlay=0:0:enable='between(t,{a:.2f},{b:.2f})'[v{i}]"); last=f"v{i}"
fc.append("[1:a]highpass=f=70,loudnorm=I=-14:TP=-1.5:LRA=9,apad=whole_dur=44[a]")
args+=["-filter_complex",";".join(fc),"-map",f"[{last}]","-map","[a]","-t","44","-c:v","libx264","-preset","medium","-crf","19","-pix_fmt","yuv420p","-r","30","-c:a","aac","-b:a","192k","-movflags","+faststart",f"{D}/google-test-utrecht_1080x1920.mp4"]
subprocess.run(args,check=True)
