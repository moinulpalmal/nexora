import { ListBasics } from '@/components/training/guides/shared/list-basics';
import {
    Bullet,
    Bullets,
    Callout,
    EnumOptions,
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
import {
    PROJECT_BILLING_METHOD_LABELS,
    PROJECT_STAGE_LABELS,
    RECORD_STATUS_LABELS,
} from '@/lib/enums';

/**
 * Projects → Management → the six stage lists: Upcoming, Evaluation, Running, On Hold, Completed
 * and Cancelled (`projects.management.{stage}`). They are one screen cut by stage, so one guide
 * serves all six registry entries in `config/training.php`; each entry has its own screenshots.
 * Source: documentation/projects.md §4 (Projects).
 */
export default function ProjectsGuide() {
    return (
        <Guide>
            <GuideSection kind="purpose">
                <Para
                    en="The client projects of the company you are working in, from the first lead to the day they finish. A project is always in exactly one stage, and each stage has its own list under Projects → Management: Upcoming, Evaluation, Running, On Hold, Completed and Cancelled. Moving a project to another stage moves it to that list. This guide covers all six lists — they look and work the same."
                    bn="আপনি যে কোম্পানিতে কাজ করছেন তার ক্লায়েন্ট প্রকল্পগুলো — প্রথম সম্ভাবনা থেকে শেষ হওয়ার দিন পর্যন্ত। একটি প্রকল্প সবসময় ঠিক একটি ধাপে থাকে, এবং প্রতিটি ধাপের নিজস্ব তালিকা আছে Projects → Management-এর নিচে: Upcoming, Evaluation, Running, On Hold, Completed ও Cancelled। প্রকল্পকে অন্য ধাপে সরালে সেটি সেই তালিকায় চলে যায়। এই নির্দেশিকা ছয়টি তালিকার সবকটির জন্য — দেখতে ও কাজে সবগুলো একই রকম।"
                />
            </GuideSection>

            <GuideSection kind="who">
                <Para
                    en={
                        <>
                            <Ui>projects.management.projects.view</Ui> opens all
                            six lists. <Ui>…create</Ui>, <Ui>…update</Ui> and{' '}
                            <Ui>…delete</Ui> add, edit and delete;{' '}
                            <Ui>…change-stage</Ui> moves projects between lists;{' '}
                            <Ui>…reopen</Ui> is also needed to move a project
                            out of Completed or Cancelled; <Ui>…restore</Ui> and{' '}
                            <Ui>…force-delete</Ui> work on the Deleted tab. The
                            project-manager role holds them all. You also need a
                            company to work in.
                        </>
                    }
                    bn={
                        <>
                            <Ui>projects.management.projects.view</Ui> থাকলে
                            ছয়টি তালিকাই খোলা যায়। <Ui>…create</Ui>,{' '}
                            <Ui>…update</Ui> ও <Ui>…delete</Ui> দিয়ে যোগ,
                            সম্পাদনা ও মোছা যায়; <Ui>…change-stage</Ui> দিয়ে
                            প্রকল্পকে এক তালিকা থেকে অন্য তালিকায় সরানো যায়;
                            Completed বা Cancelled থেকে সরাতে এর সাথে{' '}
                            <Ui>…reopen</Ui>-ও লাগে; <Ui>…restore</Ui> ও{' '}
                            <Ui>…force-delete</Ui> Deleted ট্যাবে কাজ করে।
                            project-manager রোলের কাছে এর সবগুলোই আছে। এর সাথে
                            কাজ করার জন্য একটি কোম্পানিও লাগবে।
                        </>
                    }
                />
            </GuideSection>

            <GuideSection kind="before">
                <Para
                    en="Check the company switcher in the header: the lists, and every project you add, belong to the company shown there. Before you add a project, the client must already exist (Projects → Settings → Clients) and so must the employee who will manage it (HRM → Employees). If the screen says to select a company, choose one from the switcher; if it says you have none, ask an administrator to give you one."
                    bn="হেডারের কোম্পানি সুইচারটি দেখে নিন: তালিকাগুলো এবং আপনি যে প্রকল্প যোগ করবেন সবই সেখানে দেখানো কোম্পানির। প্রকল্প যোগ করার আগে ক্লায়েন্ট (Projects → Settings → Clients) এবং যিনি এটি পরিচালনা করবেন সেই কর্মী (HRM → Employees) আগে থেকেই থাকতে হবে। স্ক্রিনে কোম্পানি বেছে নিতে বললে সুইচার থেকে একটি বেছে নিন; যদি বলে আপনার কোনো কোম্পানি নেই, তাহলে একজন অ্যাডমিনিস্ট্রেটরকে একটি দিতে বলুন।"
                />
            </GuideSection>

            <GuideSection kind="steps">
                <Steps>
                    <Step
                        en="Open Projects → Management and choose a stage. The title names the stage and the description names the company. Search by number or name, or pick a client, manager or billing method, in the row under the headings."
                        bn="Projects → Management খুলে একটি ধাপ বেছে নিন। শিরোনামে ধাপের নাম এবং বর্ণনায় কোম্পানির নাম থাকে। শিরোনামের নিচের সারিতে নম্বর বা নাম দিয়ে খুঁজুন, অথবা ক্লায়েন্ট, ম্যানেজার বা বিলিং পদ্ধতি বেছে নিন।"
                    >
                        <Shot
                            id="overview"
                            en="The projects of the selected company in this stage, with the company switcher in the header."
                            bn="বেছে নেওয়া কোম্পানির এই ধাপের প্রকল্পগুলো, হেডারে কোম্পানি সুইচারসহ।"
                        />
                    </Step>
                    <Step
                        en="To see everything about one project — its tender, client and manager contacts — press its number or name. Its details page offers the same actions as the row."
                        bn="একটি প্রকল্পের সবকিছু — টেন্ডার, ক্লায়েন্ট ও ম্যানেজারের যোগাযোগ — দেখতে তার নম্বর বা নামে চাপুন। বিবরণ পেজে সারির কাজগুলোই পাওয়া যায়।"
                    />
                    <Step
                        en={
                            <>
                                To add a project, open <Ui>Upcoming</Ui> — every
                                project starts there; the other lists have no
                                New project button. Press <Ui>New project</Ui>,
                                fill in the name, client, project manager,
                                billing method and currency, and save with{' '}
                                <Ui>Save &amp; close</Ui> — or{' '}
                                <Ui>Save &amp; add another</Ui> to keep going.
                                The project number is made for you.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্প যোগ করতে <Ui>Upcoming</Ui> খুলুন —
                                প্রতিটি প্রকল্প সেখান থেকেই শুরু হয়; অন্য
                                তালিকাগুলোতে New project বোতাম নেই।{' '}
                                <Ui>New project</Ui> চেপে নাম, ক্লায়েন্ট,
                                প্রকল্প ম্যানেজার, বিলিং পদ্ধতি ও মুদ্রা দিন,
                                তারপর <Ui>Save &amp; close</Ui> দিয়ে সেভ করুন —
                                অথবা আরও যোগ করতে{' '}
                                <Ui>Save &amp; add another</Ui>। প্রকল্প নম্বর
                                আপনার জন্য নিজে থেকেই তৈরি হয়।
                            </>
                        }
                    />
                    <Step
                        en={
                            <>
                                To move a project to another stage, press{' '}
                                <Ui>Change stage</Ui> on its row, choose the
                                stage and press <Ui>Move</Ui>. The project
                                leaves this list and appears in the one you
                                chose. Any stage can move to any other, forward
                                or back. To move several at once, tick their
                                rows and use <Ui>Change stage</Ui> in the bar
                                that appears.{' '}
                                <Ui>
                                    Moving forward is blocked while an earlier
                                    phase still has open tasks
                                </Ui>{' '}
                                — the dialog greys out the stages this would
                                block and says why; moving backward, to On Hold,
                                or to Cancelled is never blocked.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্পকে অন্য ধাপে সরাতে তার সারিতে{' '}
                                <Ui>Change stage</Ui> চাপুন, ধাপটি বেছে{' '}
                                <Ui>Move</Ui> চাপুন। প্রকল্পটি এই তালিকা ছেড়ে
                                আপনার বেছে নেওয়া তালিকায় চলে যায়। যেকোনো ধাপ
                                থেকে যেকোনো ধাপে যাওয়া যায়, সামনে বা পিছনে।
                                একসাথে কয়েকটি সরাতে সারিগুলোতে টিক দিন এবং যে
                                বারটি দেখা যায় তাতে <Ui>Change stage</Ui>{' '}
                                ব্যবহার করুন। আগের কোনো ধাপে চলমান টাস্ক থাকলে
                                সামনে এগোনো আটকে যায় — ডায়ালগে সেই ধাপগুলো
                                ধূসর দেখায় ও কারণ বলে দেয়; পেছনে, On Hold-এ,
                                বা Cancelled-এ যাওয়া কখনো আটকায় না।
                            </>
                        }
                    >
                        <Shot
                            id="stage"
                            en="Change stage: choose the list the project moves to."
                            bn="Change stage: প্রকল্পটি যে তালিকায় যাবে সেটি বেছে নিন।"
                        />
                    </Step>
                    <Step
                        en="To edit a project, press the pencil on its row. Its number and stage are not in the form — the number never changes, and the stage is changed with Change stage."
                        bn="প্রকল্প সম্পাদনা করতে তার সারির পেন্সিল চাপুন। নম্বর ও ধাপ ফর্মে নেই — নম্বর কখনো বদলায় না, আর ধাপ বদলাতে হয় Change stage দিয়ে।"
                    />
                    <Step
                        en="To delete several at once, tick their rows — the box in the heading ticks every row on the page — and press Delete in the bar that appears."
                        bn="একসাথে কয়েকটি মুছতে সারিগুলোতে টিক দিন — শিরোনামের বক্সটি পেজের সব সারিতে টিক দেয় — তারপর যে বারটি দেখা যায় তাতে Delete চাপুন।"
                    />
                    <Step
                        en="A deleted project waits on the Deleted tab of the list it was in, where it can be restored or deleted for good — one at a time, or ticked together and removed with Delete permanently."
                        bn="মুছে ফেলা প্রকল্প যে তালিকায় ছিল তার Deleted ট্যাবে থাকে, সেখান থেকে এটি ফিরিয়ে আনা বা চিরতরে মোছা যায় — একটি একটি করে, অথবা কয়েকটিতে টিক দিয়ে Delete permanently চেপে একসাথে।"
                    />
                </Steps>
            </GuideSection>

            <GuideSection kind="fields">
                <Para
                    en="The stages, and what each list holds:"
                    bn="ধাপগুলো এবং প্রতিটি তালিকায় কী থাকে:"
                />
                <EnumOptions
                    labels={PROJECT_STAGE_LABELS}
                    explain={{
                        upcoming: {
                            en: 'A lead has been noted; nothing assessed yet. Every project starts here.',
                            bn: 'একটি সম্ভাবনা নোট করা হয়েছে; এখনো কিছু যাচাই হয়নি। প্রতিটি প্রকল্প এখান থেকেই শুরু হয়।',
                        },
                        evaluation: {
                            en: 'Being assessed or quoted, waiting for the client’s decision.',
                            bn: 'যাচাই বা দরপত্র তৈরি চলছে, ক্লায়েন্টের সিদ্ধান্তের অপেক্ষায়।',
                        },
                        running: {
                            en: 'Contracted and in delivery.',
                            bn: 'চুক্তি হয়েছে এবং কাজ চলছে।',
                        },
                        'on-hold': {
                            en: 'Paused, by the client or the organization.',
                            bn: 'ক্লায়েন্ট বা প্রতিষ্ঠান কাজটি থামিয়ে রেখেছে।',
                        },
                        completed: {
                            en: 'Delivered. Read-only until reopened.',
                            bn: 'কাজ বুঝিয়ে দেওয়া হয়েছে। আবার না খোলা পর্যন্ত শুধু পড়া যায়।',
                        },
                        cancelled: {
                            en: 'Lost before contract, or abandoned. Read-only until reopened.',
                            bn: 'চুক্তির আগেই হারানো বা পরিত্যক্ত। আবার না খোলা পর্যন্ত শুধু পড়া যায়।',
                        },
                    }}
                />
                <Para
                    en="The New project / Edit project form:"
                    bn="New project / Edit project ফর্ম:"
                />
                <Fields>
                    <Field
                        label="Project number"
                        en="Shown only when editing, and never editable. Made for you when the project is saved: the company's short code, PRJ, the year and a running number — such as ATL-PRJ-2027-0001. The count restarts each year for each company, and a deleted project keeps its number."
                        bn="শুধু সম্পাদনার সময় দেখা যায়, বদলানো যায় না। প্রকল্প সেভ হওয়ার সময় আপনার জন্য তৈরি হয়: কোম্পানির সংক্ষিপ্ত কোড, PRJ, বছর ও ক্রমিক নম্বর — যেমন ATL-PRJ-2027-0001। প্রতি বছর প্রতিটি কোম্পানির গণনা নতুন করে শুরু হয়, আর মুছে ফেলা প্রকল্পও তার নম্বর ধরে রাখে।"
                    />
                    <Field
                        label="Name"
                        en="Required, up to 150 characters; extra spaces are removed. Two projects may share a name."
                        bn="আবশ্যক, সর্বোচ্চ ১৫০ অক্ষর; বাড়তি ফাঁকা জায়গা বাদ দেওয়া হয়। দুটি প্রকল্পের নাম এক হতে পারে।"
                    />
                    <Field
                        label="Client"
                        en="Required. One of the active clients of this company. A client made inactive later stays on the projects that already have it."
                        bn="আবশ্যক। এই কোম্পানির সক্রিয় ক্লায়েন্টদের একজন। পরে নিষ্ক্রিয় করা ক্লায়েন্ট যেসব প্রকল্পে আগে থেকেই আছে সেগুলোতে থেকে যায়।"
                    />
                    <Field
                        label="Project manager"
                        en="Required. One of the active employees of this company; the leader of the project's team. The employee cannot be deleted while a project names them, and someone already on the project's team (added on its details page) cannot be made the manager until they are removed from the team."
                        bn="আবশ্যক। এই কোম্পানির সক্রিয় কর্মীদের একজন; প্রকল্পের টিমের নেতা। কোনো প্রকল্প যতদিন তাঁর নাম ধরে রাখে ততদিন কর্মীকে মোছা যায় না, আর প্রকল্পের টিমে (বিবরণ পেজে যোগ করা) থাকা কাউকে টিম থেকে বাদ না দেওয়া পর্যন্ত ম্যানেজার করা যায় না।"
                    />
                    <Field
                        label="Tender type"
                        en="Optional. How the project was procured, from Projects → Settings → Tender Types. Choosing one makes the next three fields required."
                        bn="ঐচ্ছিক। প্রকল্পটি কীভাবে সংগ্রহ করা হয়েছিল, Projects → Settings → Tender Types থেকে। এটি বেছে নিলে পরের তিনটি ঘর আবশ্যক হয়ে যায়।"
                    />
                    <Field
                        label="Tender security amount"
                        en="Required with a tender type. The security deposited with the bid, in the project's currency, with at most two decimals. Enter 0 if none was asked for."
                        bn="টেন্ডার টাইপ থাকলে আবশ্যক। দরপত্রের সাথে জমা দেওয়া জামানত, প্রকল্পের মুদ্রায়, দশমিকের পর সর্বোচ্চ দুই ঘর। জামানত না চাওয়া হলে 0 লিখুন।"
                    />
                    <Field
                        label="Tender submission date"
                        en="Required with a tender type. The date and time the tender is submitted, kept exactly as typed. It may be in the past. Upcoming and Evaluation show it in a Tender submission column you can sort."
                        bn="টেন্ডার টাইপ থাকলে আবশ্যক। টেন্ডার জমা দেওয়ার তারিখ ও সময়, যেভাবে লেখেন ঠিক সেভাবে রাখা হয়। আগের তারিখও দেওয়া যায়। Upcoming ও Evaluation তালিকায় Tender submission কলামে এটি দেখা যায় এবং সাজানো যায়।"
                    />
                    <Field
                        label="Tender description"
                        en="Required with a tender type. What the tender is for, up to 5,000 characters."
                        bn="টেন্ডার টাইপ থাকলে আবশ্যক। টেন্ডারটি কীসের জন্য, সর্বোচ্চ ৫,০০০ অক্ষর।"
                    />
                    <Field
                        label="Billing method"
                        en="Required. How the project will be billed:"
                        bn="আবশ্যক। প্রকল্পের বিল কীভাবে করা হবে:"
                    />
                </Fields>
                <EnumOptions
                    labels={PROJECT_BILLING_METHOD_LABELS}
                    explain={{
                        milestone: {
                            en: 'A fixed amount per milestone, billed when the milestone is complete.',
                            bn: 'প্রতিটি মাইলস্টোনের জন্য নির্দিষ্ট অঙ্ক, মাইলস্টোন সম্পন্ন হলে বিল হয়।',
                        },
                        'time-and-materials': {
                            en: 'Approved hours multiplied by each member’s billing rate.',
                            bn: 'অনুমোদিত ঘণ্টাকে প্রতিটি সদস্যের বিলিং রেট দিয়ে গুণ করে।',
                        },
                    }}
                />
                <Fields>
                    <Field
                        label="Currency"
                        en="Required. The currency of the budget and, later, of the billing — one of the currencies the active countries use (Admin → Countries). It starts as BDT."
                        bn="আবশ্যক। বাজেট এবং পরে বিলিংয়ের মুদ্রা — সক্রিয় দেশগুলোর ব্যবহৃত মুদ্রাগুলোর একটি (Admin → Countries)। শুরুতে BDT থাকে।"
                    />
                    <Field
                        label="Start date / End date"
                        en="Optional. The end date cannot be before the start date."
                        bn="ঐচ্ছিক। শেষের তারিখ শুরুর তারিখের আগে হতে পারে না।"
                    />
                    <Field
                        label="Budget"
                        en="Optional, in the project's currency, with at most two decimal places."
                        bn="ঐচ্ছিক, প্রকল্পের মুদ্রায়, দশমিকের পর সর্বোচ্চ দুই ঘর।"
                    />
                    <Field
                        label="Description"
                        en="Optional notes, up to 5,000 characters. Shown in the form, not in the list."
                        bn="ঐচ্ছিক নোট, সর্বোচ্চ ৫,০০০ অক্ষর। ফর্মে দেখা যায়, তালিকায় নয়।"
                    />
                    <Field
                        label="Status"
                        en="Whether the project is in use. It is not the stage: an Inactive project keeps its stage and stays on record."
                        bn="প্রকল্পটি ব্যবহারে আছে কি না। এটি ধাপ নয়: নিষ্ক্রিয় প্রকল্প তার ধাপেই থাকে এবং রেকর্ডে থাকে।"
                    />
                </Fields>
                <EnumOptions
                    labels={RECORD_STATUS_LABELS}
                    explain={{
                        A: {
                            en: 'In use, and offered for new entries.',
                            bn: 'ব্যবহারে আছে, নতুন এন্ট্রির জন্য দেখানো হয়।',
                        },
                        I: {
                            en: 'Kept on record but no longer offered.',
                            bn: 'রেকর্ডে রাখা আছে, কিন্তু আর দেখানো হয় না।',
                        },
                    }}
                />
                <Bullets>
                    <Bullet
                        en="There is no company field: a project always belongs to the company selected in the header."
                        bn="কোনো কোম্পানি ঘর নেই: প্রকল্প সবসময় হেডারে বেছে নেওয়া কোম্পানির অধীনে যায়।"
                    />
                    <Bullet
                        en="A Completed or Cancelled project cannot be edited. Moving it out of those stages is a reopen, which needs its own permission."
                        bn="Completed বা Cancelled প্রকল্প সম্পাদনা করা যায় না। সেই ধাপ থেকে সরানোকে বলে reopen, যার জন্য আলাদা অনুমতি লাগে।"
                    />
                    <Bullet
                        en="Every stage change is recorded in the audit trail — who moved the project, when, and from which stage."
                        bn="প্রতিটি ধাপ বদল অডিট ট্রেইলে লেখা থাকে — কে প্রকল্পটি সরিয়েছেন, কখন, এবং কোন ধাপ থেকে।"
                    />
                    <Bullet
                        en="There is no spreadsheet import: projects are added one by one."
                        bn="স্প্রেডশিট ইমপোর্ট নেই: প্রকল্প একটি একটি করে যোগ করতে হয়।"
                    />
                </Bullets>
                <ListBasics deletedTab />
            </GuideSection>

            <GuideSection kind="messages">
                <Message
                    text="A Completed project cannot be edited. Reopen it first by moving it to another stage."
                    en="The project is Completed or Cancelled. Use Change stage to move it back to a working stage — you need the reopen permission — then edit it."
                    bn="প্রকল্পটি Completed বা Cancelled। Change stage দিয়ে এটিকে কাজের কোনো ধাপে ফিরিয়ে আনুন — এর জন্য reopen অনুমতি লাগবে — তারপর সম্পাদনা করুন।"
                />
                <Message
                    text="A Completed project can only be moved by someone allowed to reopen projects."
                    en="Moving a project out of Completed or Cancelled is a reopen. Ask someone who holds the reopen permission."
                    bn="Completed বা Cancelled থেকে প্রকল্প সরানো একটি reopen। যাঁর reopen অনুমতি আছে তাঁকে বলুন।"
                />
                <Message
                    text="2 open tasks in Evaluation. Complete them first."
                    en="A move forward is blocked by open work in an earlier phase, named with its stage. Open the Tasks tab, complete, reassign or delete those tasks, then move the project again — or move it to On Hold or Cancelled instead, which are never blocked."
                    bn="আগের কোনো ধাপের চলমান কাজের কারণে সামনে যাওয়া আটকে গেছে, ধাপসহ উল্লেখ করা হয়েছে। Tasks ট্যাব খুলুন, সেই টাস্কগুলো সম্পন্ন, পুনর্বণ্টন বা মুছে ফেলুন, তারপর আবার সরান — অথবা On Hold বা Cancelled-এ সরান, যা কখনো আটকায় না।"
                />
                <Message
                    text="The project is already Running."
                    en="You chose the stage the project is already in. Pick a different one."
                    bn="আপনি প্রকল্পটি যে ধাপে আছে সেটিই বেছেছেন। অন্য একটি বেছে নিন।"
                />
                <Message
                    text="Choose an active client of this company."
                    en="The client is missing, inactive, deleted, or belongs to another company."
                    bn="ক্লায়েন্ট দেওয়া হয়নি, নিষ্ক্রিয়, মুছে ফেলা, অথবা অন্য কোম্পানির।"
                />
                <Message
                    text="Choose an active employee of this company."
                    en="The project manager is missing, inactive, deleted, or works for another company."
                    bn="প্রকল্প ম্যানেজার দেওয়া হয়নি, নিষ্ক্রিয়, মুছে ফেলা, অথবা অন্য কোম্পানির।"
                />
                <Message
                    text="This person is a member of the project. Remove them from the team first."
                    en="The person you chose as manager is on this project's team. Open the project's details page, remove them from the Team card, then save the new manager."
                    bn="আপনার বেছে নেওয়া ম্যানেজার এই প্রকল্পের টিমে আছেন। প্রকল্পের বিবরণ পেজ খুলে Team কার্ড থেকে তাঁকে বাদ দিন, তারপর নতুন ম্যানেজার সংরক্ষণ করুন।"
                />
                <Message
                    text="Enter the tender submission date and time, because a tender type is chosen."
                    en="A tender type needs all three tender fields; the security amount and the description say the same. A project entered before these fields existed asks for them the next time you edit it. If it did not come from a tender, clear the tender type."
                    bn="টেন্ডার টাইপ থাকলে টেন্ডারের তিনটি ঘরই লাগে; জামানত ও বিবরণের ক্ষেত্রেও একই বার্তা আসে। এই ঘরগুলো চালুর আগে যোগ করা প্রকল্প পরের বার সম্পাদনার সময় এগুলো চাইবে। প্রকল্পটি টেন্ডার থেকে না এলে টেন্ডার টাইপ মুছে দিন।"
                />
                <Message
                    text="The end date cannot be before the start date."
                    en="Correct one of the two dates."
                    bn="দুটি তারিখের একটি ঠিক করুন।"
                />
                <Message
                    text="Choose one of the listed currencies."
                    en="Only the currencies of the active countries can be used. Add the country in Admin → Countries first."
                    bn="শুধু সক্রিয় দেশগুলোর মুদ্রা ব্যবহার করা যায়। আগে Admin → Countries-এ দেশটি যোগ করুন।"
                />
                <Message
                    text="Select a company in the header before adding a project."
                    en="No company is selected. Choose one from the switcher and try again."
                    bn="কোনো কোম্পানি বেছে নেওয়া হয়নি। সুইচার থেকে একটি বেছে নিয়ে আবার চেষ্টা করুন।"
                />
            </GuideSection>

            <GuideSection kind="mistakes">
                <Callout
                    tone="danger"
                    en="Adding projects while the wrong company is selected puts them in that company — nothing warns you. Look at the switcher and the page description before saving."
                    bn="ভুল কোম্পানি বেছে নেওয়া অবস্থায় প্রকল্প যোগ করলে সেগুলো সেই কোম্পানিতেই চলে যায় — কোনো সতর্কবার্তা আসে না। সেভ করার আগে সুইচার ও পেজের বর্ণনা দেখে নিন।"
                />
                <Callout
                    tone="warn"
                    en="A project that seems to have vanished has probably been moved to another stage, or deleted. Look in the other lists, and on the Deleted tab."
                    bn="যে প্রকল্প হারিয়ে গেছে মনে হচ্ছে সেটি সম্ভবত অন্য ধাপে সরানো হয়েছে, অথবা মুছে ফেলা হয়েছে। অন্য তালিকাগুলোতে এবং Deleted ট্যাবে দেখুন।"
                />
                <Callout
                    tone="warn"
                    en="A client, a tender type or an employee that a project still names — deleted projects included — cannot be deleted. Move the projects to another client, tender type or manager first, or make the row Inactive instead."
                    bn="কোনো প্রকল্প যে ক্লায়েন্ট, টেন্ডার টাইপ বা কর্মীর নাম এখনো ধরে রেখেছে — মুছে ফেলা প্রকল্পসহ — তাকে মোছা যায় না। আগে প্রকল্পগুলোকে অন্য ক্লায়েন্ট, টেন্ডার টাইপ বা ম্যানেজারে সরান, অথবা সেটিকে Inactive করুন।"
                />
            </GuideSection>

            <GuideSection kind="related">
                <RelatedGuide
                    to="projects.management.upcoming.show"
                    en="One project's details page."
                    bn="একটি প্রকল্পের বিবরণ পেজ।"
                />
                <RelatedGuide
                    to="projects.settings.clients"
                    en="The clients projects are for."
                    bn="যাদের জন্য প্রকল্পগুলো।"
                />
                <RelatedGuide
                    to="projects.settings.tender-types"
                    en="How a project was procured."
                    bn="প্রকল্প কীভাবে সংগ্রহ করা হয়েছিল।"
                />
                <RelatedGuide
                    to="hrm.employees"
                    en="The employees who manage projects."
                    bn="যে কর্মীরা প্রকল্প পরিচালনা করেন।"
                />
                <RelatedGuide
                    to="admin.countries"
                    en="Where the currencies come from."
                    bn="মুদ্রাগুলো যেখান থেকে আসে।"
                />
            </GuideSection>
        </Guide>
    );
}
