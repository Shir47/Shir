const {chromium}=require('playwright');const S=process.argv[2]+'/vid/';
const T=[['Sign in','Go to maktabalzahra.org.au and tap Log in. Use your phone number or username, and your password.'],
['Choose your child','Families see all their children. Tap one to open their page.'],
['Absent or late?','Tap “Give the reason” to tell the Maktab why.'],
['Homework to do','New homework is at the top. Tap Open to see it and send it in.'],
['Notices','News from the Maktab and the teacher is here.'],
['Class and attendance','See the teacher, attendance, points and place in class.'],
['All homework','Done, or still to do. Tap Submit when it is finished.'],
['My progress','Attendance, points and homework for this term.'],
['Badges and results','Earn badges and see your exam marks.'],
['The bottom bar','Home, Homework, Progress and Alerts are always one tap away.'],
['English or Dari','Change the language at the top. The moon gives a dark look.'],
['Alerts','The bell shows what is new for you.'],
['Your account','Tap your initials for your profile, or to sign out.'],
['Put it on your phone','Add the app to your home screen. It opens like a normal app.']];
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:1920}});const U='http://127.0.0.1:8097/slide.html?';let k=0;const N=T.length+2;
const go=async q=>{await p.goto(U+new URLSearchParams(q));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(250);await p.screenshot({path:S+'f'+String(k).padStart(2,'0')+'.png'});k++};
await go({big:1,t:'How to use the Maktab student app',s:'A short guide for families and students',w:100/N});
for(let i=0;i<T.length;i++)await go({n:i+1,t:T[i][0],s:T[i][1],img:'s'+String(i+1).padStart(2,'0')+'.png',w:100*(i+2)/N});
await go({big:1,t:'Need help?',s:'Call or message the Maktab',pill:'0414 012 964',x:'maktabalzahra.org.au',w:100});
console.log(k);await b.close()})()
