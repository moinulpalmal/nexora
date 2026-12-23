import {
    Bullet,
    Bullets,
    Callout,
    Field,
    Fields,
    Guide,
    GuideSection,
    Message,
    Para,
    RelatedGuide,
    Shot,
    Step,
    Steps,
    Ui,
} from '@/components/training/vocabulary';

/**
 * Projects → Management → one project's details page (`projects.management.{stage}.show`). Every
 * stage has its own route and registry entry in `config/training.php`, each with its own
 * screenshot, and they all share this guide.
 * Source: documentation/projects.md §4 (Project details page).
 */
export default function ProjectDetailsGuide() {
    return (
        <Guide>
            <GuideSection kind="purpose">
                <Para
                    en="Everything about one project on one page — its billing and budget, the tender it came from, the client and the project manager with their contact details — and every action you can take on it."
                    bn="একটি প্রকল্পের সবকিছু এক পেজে — বিলিং ও বাজেট, যে টেন্ডার থেকে এসেছে, ক্লায়েন্ট ও প্রকল্প ম্যানেজার এবং তাঁদের যোগাযোগের তথ্য — আর এর উপর যা যা করা যায় সব।"
                />
            </GuideSection>

            <GuideSection kind="who">
                <Para
                    en={
                        <>
                            <Ui>projects.management.projects.view</Ui> opens the
                            page. The buttons follow the same permissions as the
                            lists: <Ui>…change-stage</Ui> (and <Ui>…reopen</Ui>{' '}
                            to leave Completed or Cancelled), <Ui>…update</Ui>,{' '}
                            <Ui>…delete</Ui>, <Ui>…restore</Ui> and{' '}
                            <Ui>…force-delete</Ui>. <Ui>History</Ui> appears
                            only if you may read the audit log (
                            <Ui>admin.audit-logs.view</Ui>).
                        </>
                    }
                    bn={
                        <>
                            <Ui>projects.management.projects.view</Ui> থাকলে
                            পেজটি খোলা যায়। বোতামগুলোর অনুমতি তালিকার মতোই:{' '}
                            <Ui>…change-stage</Ui> (Completed বা Cancelled থেকে
                            বের করতে সাথে <Ui>…reopen</Ui>), <Ui>…update</Ui>,{' '}
                            <Ui>…delete</Ui>, <Ui>…restore</Ui> ও{' '}
                            <Ui>…force-delete</Ui>। <Ui>History</Ui> শুধু তখনই
                            দেখা যায় যখন আপনি অডিট লগ পড়তে পারেন (
                            <Ui>admin.audit-logs.view</Ui>)।
                        </>
                    }
                />
            </GuideSection>

            <GuideSection kind="before">
                <Para
                    en="The page shows projects of the company selected in the header only. To open one, go to Projects → Management, choose its stage and press the project's number or name."
                    bn="পেজটি শুধু হেডারে বেছে নেওয়া কোম্পানির প্রকল্প দেখায়। একটি প্রকল্প খুলতে Projects → Management-এ গিয়ে তার ধাপ বেছে নিন এবং প্রকল্পের নম্বর বা নামে চাপুন।"
                />
            </GuideSection>

            <GuideSection kind="steps">
                <Steps>
                    <Step
                        en="Read the project in the cards. The line above the name shows its number, its stage and whether it is Active. The link at the top goes back to the list of that stage."
                        bn="কার্ডগুলোতে প্রকল্পটি পড়ুন। নামের উপরের সারিতে নম্বর, ধাপ এবং এটি Active কি না দেখা যায়। উপরের লিংকটি সেই ধাপের তালিকায় ফিরিয়ে নেয়।"
                    >
                        <Shot
                            id="overview"
                            en="One project: its actions at the top, its details in cards."
                            bn="একটি প্রকল্প: উপরে কাজের বোতাম, নিচে কার্ডে বিবরণ।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Press <Ui>Change stage</Ui>, choose the stage
                                and press <Ui>Move</Ui>. You stay on the
                                project, now in its new stage.
                            </>
                        }
                        bn={
                            <>
                                <Ui>Change stage</Ui> চেপে ধাপটি বেছে{' '}
                                <Ui>Move</Ui> চাপুন। আপনি প্রকল্পের পেজেই
                                থাকবেন, এবার নতুন ধাপে।
                            </>
                        }
                    />
                    <Step
                        en={
                            <>
                                Press <Ui>Edit</Ui> to change the project's
                                details. A Completed or Cancelled project has no
                                Edit button — move it to another stage first.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্পের তথ্য বদলাতে <Ui>Edit</Ui> চাপুন।
                                Completed বা Cancelled প্রকল্পে Edit বোতাম থাকে
                                না — আগে অন্য ধাপে সরান।
                            </>
                        }
                    />
                    <Step
                        en={
                            <>
                                Press <Ui>Delete</Ui> to move it to Deleted. The
                                page stays open and offers <Ui>Restore</Ui> and{' '}
                                <Ui>Delete permanently</Ui> instead. After a
                                permanent delete you are taken back to the list.
                            </>
                        }
                        bn={
                            <>
                                Deleted-এ সরাতে <Ui>Delete</Ui> চাপুন। পেজটি
                                খোলা থাকে এবং তখন <Ui>Restore</Ui> ও{' '}
                                <Ui>Delete permanently</Ui> দেখায়। চিরতরে মোছার
                                পর আপনাকে তালিকায় ফিরিয়ে নেওয়া হয়।
                            </>
                        }
                    />
                    <Step
                        en={
                            <>
                                Press <Ui>History</Ui> to see every recorded
                                change to the project, stage moves included.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্পের সব পরিবর্তন, ধাপ বদলসহ, দেখতে{' '}
                                <Ui>History</Ui> চাপুন।
                            </>
                        }
                    />
                </Steps>
            </GuideSection>

            <GuideSection kind="fields">
                <Para en="The cards:" bn="কার্ডগুলো:" />
                <Fields>
                    <Field
                        label="Overview"
                        en="Billing method, currency, budget, start date and end date."
                        bn="বিলিং পদ্ধতি, মুদ্রা, বাজেট, শুরু ও শেষের তারিখ।"
                    />
                    <Field
                        label="Tender"
                        en="Tender type, the date and time it was submitted (shown exactly as entered), the security amount in the project's currency (0.00 means none was asked for) and the description."
                        bn="টেন্ডার টাইপ, জমা দেওয়ার তারিখ ও সময় (যেভাবে লেখা হয়েছিল ঠিক সেভাবে), প্রকল্পের মুদ্রায় জামানতের অঙ্ক (0.00 মানে কোনো জামানত চাওয়া হয়নি) এবং বিবরণ।"
                    />
                    <Field
                        label="Client"
                        en="Name, code, contact person, phone and email, from Projects → Settings → Clients."
                        bn="নাম, কোড, যোগাযোগের ব্যক্তি, ফোন ও ইমেইল — Projects → Settings → Clients থেকে।"
                    />
                    <Field
                        label="Project manager"
                        en="Name, employee ID, designation, official mobile number and email, from HRM → Employees. Salary and personal numbers are never shown here."
                        bn="নাম, কর্মী আইডি, পদবি, অফিসিয়াল মোবাইল নম্বর ও ইমেইল — HRM → Employees থেকে। বেতন বা ব্যক্তিগত নম্বর এখানে কখনো দেখানো হয় না।"
                    />
                    <Field
                        label="Record"
                        en="Who created the project and who last changed it, with the date and time."
                        bn="কে প্রকল্পটি তৈরি করেছেন এবং কে শেষবার বদলেছেন, তারিখ ও সময়সহ।"
                    />
                </Fields>
                <Bullets>
                    <Bullet
                        en="A dash (—) means nothing has been entered."
                        bn="ড্যাশ (—) মানে কিছু লেখা হয়নি।"
                    />
                    <Bullet
                        en="The address of the page includes the stage. An old link to a project that has since moved takes you to its current stage."
                        bn="পেজের ঠিকানায় ধাপের নাম থাকে। সরানো হয়ে গেছে এমন প্রকল্পের পুরনো লিংক আপনাকে তার বর্তমান ধাপে নিয়ে যায়।"
                    />
                </Bullets>
            </GuideSection>

            <GuideSection kind="messages">
                <Message
                    text="That project was not found in the company you are working in."
                    en="The project belongs to another company, was permanently deleted, or the address is wrong. You are taken to the list. Switch company in the header if it is another company's."
                    bn="প্রকল্পটি অন্য কোম্পানির, চিরতরে মুছে ফেলা হয়েছে, অথবা ঠিকানাটি ভুল। আপনাকে তালিকায় নেওয়া হয়। অন্য কোম্পানির হলে হেডারে কোম্পানি বদলান।"
                />
                <Message
                    text="A Completed project can only be moved by someone allowed to reopen projects."
                    en="Moving a project out of Completed or Cancelled is a reopen. Ask someone who holds the reopen permission."
                    bn="Completed বা Cancelled থেকে প্রকল্প সরানো একটি reopen। যাঁর reopen অনুমতি আছে তাঁকে বলুন।"
                />
            </GuideSection>

            <GuideSection kind="mistakes">
                <Callout
                    tone="warn"
                    en="Switching company while a project is open takes you to the list: that project belongs to the company you left."
                    bn="প্রকল্প খোলা অবস্থায় কোম্পানি বদলালে আপনি তালিকায় চলে যাবেন: প্রকল্পটি আগের কোম্পানির।"
                />
            </GuideSection>

            <GuideSection kind="related">
                <RelatedGuide
                    to="projects.management.upcoming"
                    en="The project lists, and the project form."
                    bn="প্রকল্পের তালিকা এবং প্রকল্প ফর্ম।"
                />
                <RelatedGuide
                    to="projects.settings.clients"
                    en="The clients projects are for."
                    bn="যাদের জন্য প্রকল্পগুলো।"
                />
                <RelatedGuide
                    to="hrm.employees"
                    en="The employees who manage projects."
                    bn="যে কর্মীরা প্রকল্প পরিচালনা করেন।"
                />
            </GuideSection>
        </Guide>
    );
}
