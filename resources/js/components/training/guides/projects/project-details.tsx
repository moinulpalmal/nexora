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
                    en="Everything about one project on one page — its billing and budget, the tender it came from and the papers and products the tender needs, the client, the project manager and the team working under them, with their contact details — and every action you can take on it. It opens on an Overview tab that summarises the project; the team, the tender documents and the tender products each have a tab of their own."
                    bn="একটি প্রকল্পের সবকিছু এক পেজে — বিলিং ও বাজেট, যে টেন্ডার থেকে এসেছে ও তার জন্য লাগা কাগজপত্র ও পণ্য, ক্লায়েন্ট, প্রকল্প ম্যানেজার এবং তাঁর অধীনে কাজ করা টিম, তাঁদের যোগাযোগের তথ্যসহ — আর এর উপর যা যা করা যায় সব। পেজটি খোলে Overview ট্যাবে, যা প্রকল্পের সারসংক্ষেপ দেখায়; টিম, টেন্ডার ডকুমেন্ট ও টেন্ডার পণ্যের জন্য আলাদা আলাদা ট্যাব আছে।"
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
                            <Ui>admin.audit-logs.view</Ui>). Anyone who can open
                            the page reads the Team tab; changing the team has
                            its own permissions:{' '}
                            <Ui>projects.management.members.create</Ui> (Add
                            members), <Ui>…members.update</Ui> (change a role),{' '}
                            <Ui>…members.deactivate</Ui> and{' '}
                            <Ui>…members.activate</Ui>. A member is deactivated,
                            never deleted: if they carry open tasks or are
                            responsible for a tender document, you choose who
                            takes over before the write goes through. The
                            project-manager role holds all four. The Tender
                            documents tab is read by everyone who can open the
                            page; writing it needs{' '}
                            <Ui>projects.management.tender-documents.create</Ui>
                            , <Ui>…update</Ui> and <Ui>…delete</Ui> for the list
                            of papers, and <Ui>…upload</Ui> for their files —
                            which also requires you to be the person responsible
                            for the document or the project manager (or, when
                            nobody is responsible, any member of the team). A
                            super admin may upload to any document. The
                            project-member role holds upload, so a team member
                            given that role can add the papers they are
                            responsible for. The Tender products tab is read by
                            everyone who can open the page, prices included;
                            changing its list needs{' '}
                            <Ui>projects.management.tender-products.create</Ui>,{' '}
                            <Ui>…update</Ui> or <Ui>…delete</Ui> and you must
                            also be the project manager or a member of the team
                            (a super admin may change any project's list). The
                            project-manager role holds all three.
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
                            <Ui>admin.audit-logs.view</Ui>)। পেজটি যিনি খুলতে
                            পারেন তিনিই Team ট্যাব দেখতে পান; টিম বদলানোর আলাদা
                            অনুমতি আছে:{' '}
                            <Ui>projects.management.members.create</Ui> (Add
                            members), <Ui>…members.update</Ui> (ভূমিকা বদলানো),{' '}
                            <Ui>…members.deactivate</Ui> ও{' '}
                            <Ui>…members.activate</Ui>। একজন সদস্যকে শুধু
                            নিষ্ক্রিয় করা হয়, কখনো মুছে ফেলা হয় না: তাঁর কাছে
                            চলমান টাস্ক থাকলে বা তিনি কোনো টেন্ডার ডকুমেন্টের
                            দায়িত্বে থাকলে, লেখার আগে কে তা গ্রহণ করবেন তা বেছে
                            নিতে হয়। project-manager রোলের কাছে চারটিই আছে।
                            Tender documents ট্যাব পেজটি যিনি খুলতে পারেন তিনিই
                            পড়তে পারেন; কাগজের তালিকা লেখার জন্য লাগে{' '}
                            <Ui>projects.management.tender-documents.create</Ui>
                            , <Ui>…update</Ui> ও <Ui>…delete</Ui>, আর ফাইলের
                            জন্য <Ui>…upload</Ui> — সাথে আপনাকে ডকুমেন্টটির
                            দায়িত্বপ্রাপ্ত ব্যক্তি বা প্রকল্প ম্যানেজার হতে হবে
                            (কেউ দায়িত্বে না থাকলে টিমের যেকোনো সদস্য)। সুপার
                            অ্যাডমিন যেকোনো ডকুমেন্টে ফাইল আপলোড করতে পারেন।
                            project-member রোলে upload আছে, তাই এই রোলের টিম
                            সদস্য তাঁর দায়িত্বের কাগজ আপলোড করতে পারেন। Tender
                            products ট্যাব পেজটি যিনি খুলতে পারেন তিনিই পড়তে
                            পারেন, দামসহ; তালিকা বদলাতে লাগে{' '}
                            <Ui>projects.management.tender-products.create</Ui>,{' '}
                            <Ui>…update</Ui> বা <Ui>…delete</Ui>, সাথে আপনাকে
                            প্রকল্প ম্যানেজার বা টিমের সদস্য হতে হবে (সুপার
                            অ্যাডমিন যেকোনো প্রকল্পের তালিকা বদলাতে পারেন)।
                            project-manager রোলের কাছে তিনটিই আছে।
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
                        en="Read the project on the Overview tab, which the page always opens on. The line above the name shows its number, its stage and whether it is Active; the link at the top goes back to the list of that stage. Below it come the figures (budget, tender security, time left, the estimated total of the tender products), a block each for the tender documents, the team and the tender products, and then the cards of facts."
                        bn="Overview ট্যাবে প্রকল্পটি পড়ুন — পেজটি সবসময় এখানেই খোলে। নামের উপরের সারিতে নম্বর, ধাপ এবং এটি Active কি না দেখা যায়; উপরের লিংকটি সেই ধাপের তালিকায় ফিরিয়ে নেয়। তার নিচে অঙ্কগুলো (বাজেট, টেন্ডার জামানত, বাকি সময়, টেন্ডার পণ্যের আনুমানিক মোট), টেন্ডার ডকুমেন্ট, টিম ও টেন্ডার পণ্যের জন্য একটি করে ব্লক, তারপর তথ্যের কার্ডগুলো।"
                    >
                        <Shot
                            id="overview"
                            en="One project on its Overview tab: its actions at the top, the tabs, the summary and the cards of facts."
                            bn="একটি প্রকল্প তার Overview ট্যাবে: উপরে কাজের বোতাম, ট্যাব, সারসংক্ষেপ ও তথ্যের কার্ড।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Move between the tabs: <Ui>Overview</Ui>,{' '}
                                <Ui>Team</Ui>, <Ui>Tender documents</Ui> and{' '}
                                <Ui>Tender products</Ui>. Each shows how many it
                                holds, and a red number on Tender documents
                                counts the papers that are overdue. The{' '}
                                <Ui>View …</Ui> links in the summary open the
                                same tabs. The tab you are on stays in the
                                page's address, so refreshing the page, saving a
                                change or sending someone the link keeps you on
                                it.
                            </>
                        }
                        bn={
                            <>
                                ট্যাবগুলোর মধ্যে যান: <Ui>Overview</Ui>,{' '}
                                <Ui>Team</Ui>, <Ui>Tender documents</Ui> ও{' '}
                                <Ui>Tender products</Ui>। প্রতিটিতে কয়টি আছে তা
                                লেখা থাকে, আর Tender documents-এ একটি লাল সংখ্যা
                                মেয়াদ পেরোনো কাগজ গোনে। সারসংক্ষেপের{' '}
                                <Ui>View …</Ui> লিংকগুলো একই ট্যাব খোলে। আপনি যে
                                ট্যাবে আছেন তা পেজের ঠিকানায় থাকে, তাই পেজ
                                রিফ্রেশ করলে, কোনো বদল সংরক্ষণ করলে বা লিংক
                                পাঠালে সেই ট্যাবেই থাকবেন।
                            </>
                        }
                    />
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
                                To put people on the project, press{' '}
                                <Ui>Add members</Ui> on the Team tab. Choose an
                                employee — a row appears with their designation
                                as the role — and choose as many more as you
                                need. Change any role, then press{' '}
                                <Ui>Add 3 members</Ui> (the button counts the
                                rows). If one row is refused, none is saved.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্পে লোক যোগ করতে Team ট্যাবে{' '}
                                <Ui>Add members</Ui> চাপুন। একজন কর্মচারী বেছে
                                নিন — তাঁর পদবি ভূমিকা হিসেবে বসে একটি সারি আসবে
                                — এভাবে যত জন লাগে বেছে নিন। দরকার হলে ভূমিকা
                                বদলে <Ui>Add 3 members</Ui> চাপুন (বোতামে সারির
                                সংখ্যা লেখা থাকে)। একটি সারি বাতিল হলে কোনোটিই
                                সংরক্ষিত হয় না।
                            </>
                        }
                    >
                        <Shot
                            id="members"
                            en="The team: on an open project the Add members dialog with two people chosen, each with a role; on a Completed or Cancelled project the read-only Team tab."
                            bn="টিম: চলমান প্রকল্পে দুজন বেছে নেওয়া অবস্থায় Add members ডায়ালগ, প্রতিজনের ভূমিকাসহ; Completed বা Cancelled প্রকল্পে শুধু পড়া যায় এমন Team ট্যাব।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Press the pencil on a member to change their
                                role on this project, or the power-off icon to
                                deactivate them. Only the role can be changed;
                                to swap a person, deactivate them and add
                                another. A deactivated member moves to the
                                Inactive section below the team, where an{' '}
                                <Ui>Activate</Ui> button brings them back. If
                                they carry open tasks or are responsible for a
                                tender document, you are asked who takes those
                                over — another active member of the same team.
                                They are told through the bell about each task
                                they take over, and, while the project is
                                Upcoming, about each tender document.
                            </>
                        }
                        bn={
                            <>
                                এই প্রকল্পে কারো ভূমিকা বদলাতে তাঁর সারির কলম,
                                আর নিষ্ক্রিয় করতে পাওয়ার-অফ আইকন চাপুন। শুধু
                                ভূমিকা বদলানো যায়; কাউকে পাল্টাতে হলে তাঁকে
                                নিষ্ক্রিয় করে অন্যজনকে যোগ করুন। নিষ্ক্রিয় করা
                                সদস্য টিমের নিচে Inactive অংশে চলে যান, যেখানে{' '}
                                <Ui>Activate</Ui> বোতাম তাঁকে ফিরিয়ে আনে। তাঁর
                                কাছে চলমান টাস্ক থাকলে বা তিনি কোনো টেন্ডার
                                ডকুমেন্টের দায়িত্বে থাকলে, সেই টিমেরই আরেকজন
                                সক্রিয় সদস্যকে বেছে নিতে বলা হয়, যিনি তা গ্রহণ
                                করবেন। যে টাস্কগুলো তিনি গ্রহণ করেন, তার প্রতিটি
                                সম্পর্কে তাঁকে বেল আইকনে জানানো হয়।
                            </>
                        }
                    >
                        <Shot
                            id="deactivate"
                            en="The Deactivate member dialog, asking who takes over an open task."
                            bn="Deactivate member ডায়ালগ, একটি চলমান টাস্ক কে গ্রহণ করবেন তা জিজ্ঞেস করছে।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                While the project is Upcoming, list the papers
                                its tender needs on the{' '}
                                <Ui>Tender documents</Ui> tab: press{' '}
                                <Ui>Add document</Ui>, give it a name, an upload
                                deadline and — if you know who — the team member
                                responsible for collecting and uploading it. The
                                deadline cannot be after the tender submission
                                date. The person made responsible is told
                                through the bell.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্প Upcoming থাকা অবস্থায়{' '}
                                <Ui>Tender documents</Ui> ট্যাবে টেন্ডারের জন্য
                                লাগা কাগজের তালিকা করুন: <Ui>Add document</Ui>{' '}
                                চেপে একটি নাম, আপলোডের শেষ তারিখ এবং — জানা
                                থাকলে — যে টিম সদস্য সেটি সংগ্রহ ও আপলোডের
                                দায়িত্বে তাঁকে দিন। শেষ তারিখ টেন্ডার জমা
                                দেওয়ার তারিখের পরে হতে পারে না। যাঁকে দায়িত্ব
                                দেওয়া হলো তাঁকে বেল আইকনে জানানো হয়।
                            </>
                        }
                    >
                        <Shot
                            id="documents"
                            en="The Tender documents tab: each paper with who is responsible, its deadline and its state."
                            bn="Tender documents ট্যাব: প্রতিটি কাগজ, দায়িত্বপ্রাপ্ত ব্যক্তি, শেষ তারিখ ও অবস্থাসহ।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Press the file icon on a document to open its{' '}
                                <Ui>Files</Ui> dialog. If you may upload, choose
                                one or several images, PDF or DOCX files (up to
                                20 MB each) and press <Ui>Upload</Ui>; the
                                document becomes <Ui>Uploaded</Ui> with its
                                first file. The bin beside a file removes it.
                            </>
                        }
                        bn={
                            <>
                                ডকুমেন্টের ফাইল আইকনে চেপে তার <Ui>Files</Ui>{' '}
                                ডায়ালগ খুলুন। আপনি আপলোড করতে পারলে এক বা
                                একাধিক ছবি, PDF বা DOCX ফাইল (প্রতিটি ২০ MB
                                পর্যন্ত) বেছে <Ui>Upload</Ui> চাপুন; প্রথম ফাইল
                                আসার সাথে সাথে ডকুমেন্টটি <Ui>Uploaded</Ui> হয়।
                                ফাইলের পাশের ডাস্টবিন সেটি মুছে ফেলে।
                            </>
                        }
                    >
                        <Shot
                            id="files"
                            en="The Files dialog: the uploaded file with its size, who uploaded it and when, and the upload box."
                            bn="Files ডায়ালগ: আপলোড করা ফাইল, তার আকার, কে ও কখন আপলোড করেছেন, এবং আপলোড বক্স।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Press the eye on a file to read it in the
                                viewer, without leaving the page. An image fits
                                the window and can be zoomed and turned a
                                quarter turn; a PDF opens in the browser's own
                                reader. Use <Ui>Previous</Ui> and <Ui>Next</Ui>{' '}
                                to move between the document's files. A DOCX
                                cannot be previewed — the viewer offers{' '}
                                <Ui>Download</Ui> instead. Every time a file is
                                opened or downloaded, the project's History
                                records who did it.
                            </>
                        }
                        bn={
                            <>
                                পেজ না ছেড়ে ভিউয়ারে ফাইল পড়তে ফাইলের পাশের
                                চোখ আইকনে চাপুন। ছবি জানালায় খাপ খায় এবং
                                বড়-ছোট করা ও সিকি পাক ঘোরানো যায়; PDF
                                ব্রাউজারের নিজের রিডারে খোলে। ডকুমেন্টের
                                ফাইলগুলোর মধ্যে যেতে <Ui>Previous</Ui> ও{' '}
                                <Ui>Next</Ui> ব্যবহার করুন। DOCX-এর প্রিভিউ হয়
                                না — ভিউয়ার তখন <Ui>Download</Ui> দেয়। ফাইল
                                খোলা বা ডাউনলোড হলেই প্রকল্পের History-তে কে
                                করলেন তা লেখা হয়।
                            </>
                        }
                    >
                        <Shot
                            id="viewer"
                            en="The document viewer showing an uploaded image."
                            bn="আপলোড করা ছবি দেখাচ্ছে ডকুমেন্ট ভিউয়ার।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                While the project is Upcoming, list the goods
                                its tender asks for on the{' '}
                                <Ui>Tender products</Ui> tab — if you are the
                                project manager or on the team. Press{' '}
                                <Ui>Add product</Ui>. The product is chosen in
                                two steps: pick the <Ui>Product category</Ui>{' '}
                                first, and the <Ui>Product</Ui> box — dead until
                                then — fills with the active products of that
                                category from Projects → Settings → Products.
                                Type in it to search that category by name or
                                code. Changing the category empties the product,
                                so pick the category you want before the
                                product. Then choose the <Ui>Unit</Ui> it is
                                counted in and the <Ui>Quantity</Ui> (the unit
                                decides how many decimals are allowed).
                                Optionally add an <Ui>Estimated unit price</Ui>{' '}
                                in the project's currency, a{' '}
                                <Ui>Description</Ui> of what is required, a{' '}
                                <Ui>Delivery timeline</Ui> and <Ui>Remarks</Ui>.
                                Use <Ui>Save &amp; add another</Ui> to enter the
                                next product straight away. The same product may
                                be listed twice, for instance with different
                                specifications. Each priced line shows its
                                total, and the table's footer adds them up. The
                                pencil changes a line, the bin removes it. The
                                project manager is told through the bell when
                                someone else changes the list.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্প Upcoming থাকা অবস্থায় — আপনি প্রকল্প
                                ম্যানেজার বা টিমের সদস্য হলে —{' '}
                                <Ui>Tender products</Ui> ট্যাবে টেন্ডারে চাওয়া
                                পণ্যের তালিকা করুন। <Ui>Add product</Ui> চাপুন।
                                পণ্য বাছাই হয় দুই ধাপে: আগে{' '}
                                <Ui>Product category</Ui> বেছে নিন, তখনই এতক্ষণ
                                বন্ধ থাকা <Ui>Product</Ui> ঘরটি চালু হয় এবং
                                Projects → Settings → Products থেকে ওই
                                ক্যাটাগরির চালু পণ্যগুলো দেখায়। ঘরটিতে টাইপ
                                করলে ওই ক্যাটাগরির ভেতরে নাম বা কোড ধরে খোঁজে।
                                ক্যাটাগরি বদলালে বেছে নেওয়া পণ্য মুছে যায়, তাই
                                আগে ঠিক ক্যাটাগরিটি বাছুন। এরপর যে এককে গোনা হয়
                                সেই <Ui>Unit</Ui> এবং <Ui>Quantity</Ui> বেছে নিন
                                (পরিমাণে কয় দশমিক ঘর চলবে তা এককই ঠিক করে)।
                                চাইলে প্রকল্পের মুদ্রায়{' '}
                                <Ui>Estimated unit price</Ui>, কী লাগবে তার{' '}
                                <Ui>Description</Ui>, <Ui>Delivery timeline</Ui>{' '}
                                ও <Ui>Remarks</Ui> দিন। পরের পণ্য সঙ্গে সঙ্গে
                                দিতে <Ui>Save &amp; add another</Ui> ব্যবহার
                                করুন। একই পণ্য দুবার তোলা যায়, যেমন আলাদা
                                বিবরণসহ। দাম দেওয়া প্রতিটি লাইনে তার মোট
                                দেখায়, আর তালিকার নিচে সবগুলোর যোগফল থাকে।
                                পেনসিল লাইন বদলায়, ডাস্টবিন মুছে দেয়। অন্য কেউ
                                তালিকা বদলালে প্রকল্প ম্যানেজারকে বেল আইকনে
                                জানানো হয়।
                            </>
                        }
                    >
                        <Shot
                            id="products"
                            en="The Tender products tab: each line with its quantity and unit, estimated price, line total and delivery timeline, and the total."
                            bn="Tender products ট্যাব: প্রতিটি লাইনের পরিমাণ ও একক, আনুমানিক দাম, লাইনের মোট ও ডেলিভারি সময়সীমা, এবং সর্বমোট।"
                        />
                        <Shot
                            id="product-form"
                            en="The Add a tender product dialog: a category is chosen first, and the Product box then offers that category's products."
                            bn="Add a tender product ডায়ালগ: আগে ক্যাটাগরি বাছা হয়, তারপর Product ঘরে ওই ক্যাটাগরির পণ্যগুলো আসে।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                On any stage but Completed or Cancelled, assign
                                work on the <Ui>Tasks</Ui> tab: press{' '}
                                <Ui>Add task</Ui>, choose an active team member,
                                a name, a deadline and optionally a description
                                and remarks. The assignee is told through the
                                bell when a task is given to them, and files a
                                report — words, files, or both — with{' '}
                                <Ui>Report</Ui>, which the project manager then{' '}
                                <Ui>Accept</Ui>s or <Ui>Return</Ui>s with a
                                reason; a returned task is reported again, and a
                                completed one takes no further report. The
                                manager may also file a report on the assignee's
                                behalf. Moving a task's deadline{' '}
                                <strong>later</strong> asks for a reason, kept
                                in the thread; moving it earlier does not.
                                Anyone on the team may add a plain comment to a
                                task's thread, with files of its own; only its
                                author or the manager may delete a comment, and
                                every deletion stays in the project's History. A
                                stage cannot move forward while an earlier phase
                                still has open tasks — complete, reassign or
                                delete them first, or move the project back, to
                                On Hold, or to Cancelled instead.
                            </>
                        }
                        bn={
                            <>
                                Completed বা Cancelled ছাড়া যেকোনো ধাপে{' '}
                                <Ui>Tasks</Ui> ট্যাবে কাজ বরাদ্দ করুন:{' '}
                                <Ui>Add task</Ui> চেপে একজন সক্রিয় টিম সদস্য,
                                একটি নাম, শেষ তারিখ এবং চাইলে একটি বিবরণ ও
                                মন্তব্য দিন। কাউকে টাস্ক দেওয়া হলে তাঁকে বেল
                                আইকনে জানানো হয়। দায়িত্বপ্রাপ্ত ব্যক্তি{' '}
                                <Ui>Report</Ui> দিয়ে লেখা, ফাইল বা দুটোই জমা
                                দেন, যা প্রকল্প ম্যানেজার <Ui>Accept</Ui> করেন
                                বা কারণসহ <Ui>Return</Ui> করেন; ফেরত আসা টাস্ক
                                আবার রিপোর্ট করতে হয়, আর সম্পন্ন টাস্কে নতুন
                                রিপোর্ট নেওয়া হয় না। ম্যানেজার চাইলে
                                দায়িত্বপ্রাপ্ত ব্যক্তির পক্ষেও রিপোর্ট জমা দিতে
                                পারেন। টাস্কের শেষ তারিখ <strong>পরে</strong>{' '}
                                নিলে কারণ লাগে, যা থ্রেডে থেকে যায়; আগে আনলে
                                কারণ লাগে না। টিমের যে কেউ টাস্কের থ্রেডে সাধারণ
                                মন্তব্য ও তার সাথে ফাইল যোগ করতে পারেন; শুধু
                                লেখকই বা ম্যানেজার একটি মন্তব্য মুছতে পারেন, এবং
                                প্রতিটি মোছা প্রকল্পের History-তে থেকে যায়।
                                আগের কোনো ধাপে চলমান টাস্ক থাকলে সামনে এগোনো
                                যায় না — আগে সেগুলো সম্পন্ন, পুনর্বণ্টন বা মুছে
                                ফেলুন, অথবা প্রকল্পটি পেছনে, On Hold-এ, বা
                                Cancelled-এ সরান।
                            </>
                        }
                    >
                        <Shot
                            id="tasks"
                            en="The Tasks tab, with a thread open."
                            bn="Tasks ট্যাব, একটি থ্রেড খোলা অবস্থায়।"
                        />
                    </Step>
                    <Step
                        en={
                            <>
                                Press <Ui>History</Ui> to see every recorded
                                change to the project, stage moves, team changes
                                and tender-document and tender-product changes
                                included.
                            </>
                        }
                        bn={
                            <>
                                প্রকল্পের সব পরিবর্তন, ধাপ বদল, টিমের ও টেন্ডার
                                ডকুমেন্ট ও পণ্যের পরিবর্তনসহ, দেখতে{' '}
                                <Ui>History</Ui> চাপুন।
                            </>
                        }
                    />
                </Steps>
            </GuideSection>

            <GuideSection kind="fields">
                <Para
                    en="The tabs and the cards on them:"
                    bn="ট্যাব ও তাদের কার্ড:"
                />
                <Fields>
                    <Field
                        label="Summary (Overview tab)"
                        en="Tiles: the budget; the estimated total of the tender products (only lines with a price count); and — when the project has a tender type — the tender security amount in the project's currency (0.00 means none was asked for) and the time left to submit. The countdown (5 days left, Due today, Date passed) runs only while the project is Upcoming; on any other stage the tile shows the submission date instead. Below the tiles, one block each for the tender documents (how many are uploaded, how many are overdue, the next deadline), the team (how many people and who) and the tender products (how many lines, how many without a price), each with a View link to its tab."
                        bn="টাইল: বাজেট; টেন্ডার পণ্যের আনুমানিক মোট (শুধু দাম-দেওয়া লাইন গোনা হয়); এবং — প্রকল্পে টেন্ডার টাইপ থাকলে — প্রকল্পের মুদ্রায় টেন্ডার জামানতের অঙ্ক (0.00 মানে কোনো জামানত চাওয়া হয়নি) ও জমা দেওয়ার বাকি সময়। কাউন্টডাউন (৫ দিন বাকি, Due today, Date passed) শুধু প্রকল্প Upcoming থাকা অবস্থায় চলে; অন্য ধাপে টাইলটি জমার তারিখ দেখায়। টাইলের নিচে টেন্ডার ডকুমেন্ট (কয়টি আপলোড হয়েছে, কয়টি মেয়াদ পেরিয়েছে, পরের শেষ তারিখ), টিম (কতজন ও কারা) ও টেন্ডার পণ্যের (কয়টি লাইন, কয়টিতে দাম নেই) জন্য একটি করে ব্লক, প্রতিটিতে তার ট্যাবের View লিংক।"
                    />
                    <Field
                        label="Key facts"
                        en="The project manager (name and employee ID), billing method, currency, start date and end date."
                        bn="প্রকল্প ম্যানেজার (নাম ও কর্মী আইডি), বিলিং পদ্ধতি, মুদ্রা, শুরু ও শেষের তারিখ।"
                    />
                    <Field
                        label="Tender"
                        en="Tender type, the date and time it was submitted (shown exactly as entered) and the description."
                        bn="টেন্ডার টাইপ, জমা দেওয়ার তারিখ ও সময় (যেভাবে লেখা হয়েছিল ঠিক সেভাবে) এবং বিবরণ।"
                    />
                    <Field
                        label="Client"
                        en="Name, code, contact person, phone and email, from Projects → Settings → Clients."
                        bn="নাম, কোড, যোগাযোগের ব্যক্তি, ফোন ও ইমেইল — Projects → Settings → Clients থেকে।"
                    />
                    <Field
                        label="Team tab"
                        en="The project manager first, who leads the team (name, employee ID, designation, official mobile number and email, from HRM → Employees — salary and personal numbers are never shown), then the members in the order they joined: name and employee ID, the role on this project, designation, official mobile number and email. An Inactive mark means the employee has since been deactivated. Everyone who can open the project can read it; the buttons show only for those who may change the team, and not on a Completed, Cancelled or deleted project."
                        bn="প্রথমে প্রকল্প ম্যানেজার, যিনি টিমের নেতা (নাম, কর্মী আইডি, পদবি, অফিসিয়াল মোবাইল নম্বর ও ইমেইল — HRM → Employees থেকে; বেতন বা ব্যক্তিগত নম্বর কখনো দেখানো হয় না), তারপর সদস্যরা যোগ হওয়ার ক্রমে: নাম ও কর্মী আইডি, এই প্রকল্পে ভূমিকা, পদবি, অফিসিয়াল মোবাইল নম্বর ও ইমেইল। Inactive চিহ্ন মানে কর্মচারীকে পরে নিষ্ক্রিয় করা হয়েছে। সবাই এটি পড়তে পারেন; বোতামগুলো শুধু তাঁদের কাছে দেখা যায় যাঁরা টিম বদলাতে পারেন, আর Completed, Cancelled বা মোছা প্রকল্পে দেখা যায় না।"
                    />
                    <Field
                        label="Tender documents tab"
                        en="The papers the tender needs: name (with its description and remarks), the team member responsible, the upload deadline, the state and how many files it has. The state is Uploaded once there is at least one file; otherwise Overdue when the deadline has passed, else Pending. Everyone can read the tab and open the files; the buttons show only to those who may use them, and only while the project is Upcoming — on every other stage the tab is read-only."
                        bn="টেন্ডারের জন্য লাগা কাগজ: নাম (বিবরণ ও মন্তব্যসহ), দায়িত্বপ্রাপ্ত টিম সদস্য, আপলোডের শেষ তারিখ, অবস্থা এবং ফাইলের সংখ্যা। অন্তত একটি ফাইল থাকলে অবস্থা Uploaded; নইলে শেষ তারিখ পেরিয়ে গেলে Overdue, না হলে Pending। ট্যাবটি পড়া ও ফাইল খোলা সবার জন্য; বোতামগুলো শুধু যাঁরা ব্যবহার করতে পারেন তাঁদের কাছে এবং প্রকল্প Upcoming থাকা অবস্থায় দেখা যায় — অন্য সব ধাপে ট্যাবটি শুধু পড়া যায়।"
                    />
                    <Field
                        label="Tender products tab"
                        en="The goods the tender asks for, one line each: the product (with its code), a description of what is required, the quantity and its unit, the estimated unit price in the project's currency, the line total (quantity × price, shown only when a price is given), the delivery timeline and remarks. The footer adds up the priced lines; a line with no price adds nothing. Everyone who can open the project reads the tab, prices included; the buttons show only to the project manager and team members who hold the permission, and only while the project is Upcoming — on every other stage the tab is read-only."
                        bn="টেন্ডারে চাওয়া পণ্য, প্রতিটি আলাদা লাইনে: পণ্য (কোডসহ), কী লাগবে তার বিবরণ, পরিমাণ ও তার একক, প্রকল্পের মুদ্রায় আনুমানিক একক দাম, লাইনের মোট (পরিমাণ × দাম, দাম দেওয়া থাকলেই দেখায়), ডেলিভারি সময়সীমা ও মন্তব্য। নিচের সারি দাম-দেওয়া লাইনগুলোর যোগফল দেখায়; দাম না থাকলে লাইনটি যোগে ধরা হয় না। প্রকল্প খুলতে পারেন এমন সবাই ট্যাবটি দামসহ পড়তে পারেন; বোতামগুলো শুধু প্রকল্প ম্যানেজার ও টিমের সেই সদস্যদের কাছে দেখা যায় যাঁদের অনুমতি আছে, এবং প্রকল্প Upcoming থাকা অবস্থায় — অন্য সব ধাপে ট্যাবটি শুধু পড়া যায়।"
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
                    text="The team of a Completed project cannot be changed. Reopen it first by moving it to another stage."
                    en="A Completed or Cancelled project's team is read-only, like the project itself. Move the project to another stage (needs the reopen permission) and try again."
                    bn="Completed বা Cancelled প্রকল্পের টিম প্রকল্পের মতোই শুধু পড়া যায়। প্রকল্পটি অন্য ধাপে সরান (reopen অনুমতি লাগবে) এবং আবার চেষ্টা করুন।"
                />
                <Message
                    text="The project manager leads the team and cannot also be a member."
                    en="You chose the project's own manager. They are already at the top of the Team tab."
                    bn="আপনি প্রকল্পের নিজের ম্যানেজারকে বেছেছেন। তিনি ইতিমধ্যে Team ট্যাবের উপরে আছেন।"
                />
                <Message
                    text="Someone you chose is already on the team."
                    en="One of the people is already a member, active or deactivated. Remove them from your list, change their role with the pencil, or activate them again from the Inactive section instead."
                    bn="বেছে নেওয়া একজন ইতিমধ্যে সদস্য, সক্রিয় বা নিষ্ক্রিয় যাই হোক। তাঁকে আপনার তালিকা থেকে সরান, কলম দিয়ে ভূমিকা বদলান, অথবা Inactive অংশ থেকে তাঁকে আবার সক্রিয় করুন।"
                />
                <Message
                    text="Choose an active employee of this company."
                    en="The person is inactive, deleted or works for another company, so cannot join the team. Make them active in HRM → Employees first."
                    bn="ব্যক্তিটি নিষ্ক্রিয়, মোছা, অথবা অন্য কোম্পানির, তাই টিমে যোগ দিতে পারেন না। আগে HRM → Employees-এ তাঁকে সক্রিয় করুন।"
                />
                <Message
                    text="Tender documents can be changed only while the project is Upcoming."
                    en="The project has moved on. Tender documents are read-only on every stage but Upcoming; move the project back to Upcoming to change them."
                    bn="প্রকল্পটি এগিয়ে গেছে। Upcoming ছাড়া সব ধাপে টেন্ডার ডকুমেন্ট শুধু পড়া যায়; বদলাতে প্রকল্পটি Upcoming-এ ফিরিয়ে আনুন।"
                />
                <Message
                    text="Only Nadia Islam, who is responsible for this document, or the project manager can change its files."
                    en="The upload rule: with someone responsible, only they or the project manager may add or remove files. Ask them, or have the document handed to you in Edit. With nobody responsible, only the project manager or a team member may."
                    bn="আপলোডের নিয়ম: কেউ দায়িত্বে থাকলে শুধু তিনি বা প্রকল্প ম্যানেজার ফাইল যোগ বা মুছতে পারেন। তাঁকে বলুন, অথবা Edit-এ ডকুমেন্টটি আপনাকে দেওয়ান। কেউ দায়িত্বে না থাকলে শুধু প্রকল্প ম্যানেজার বা টিমের সদস্য পারেন।"
                />
                <Message
                    text="This project already has a tender document with that name."
                    en="Two papers on one project cannot share a name (capital letters do not matter). Choose another name."
                    bn="একই প্রকল্পে দুটি কাগজের একই নাম হতে পারে না (বড়-ছোট হাতের অক্ষর ধর্তব্য নয়)। অন্য নাম দিন।"
                />
                <Message
                    text="The upload deadline cannot be after the tender submission date."
                    en="Papers must be collected before the tender is submitted. Choose an earlier date, or change the submission date in the project's Edit."
                    bn="টেন্ডার জমার আগেই কাগজ সংগ্রহ করতে হবে। আগের একটি তারিখ দিন, অথবা প্রকল্পের Edit-এ জমা দেওয়ার তারিখ বদলান।"
                />
                <Message
                    text="Only images (JPG, PNG, WebP), PDF and DOCX files can be uploaded."
                    en="The file is another type, or is not what its name says. Each file can be at most 20 MB."
                    bn="ফাইলটি অন্য ধরনের, অথবা নামে যা লেখা তা নয়। প্রতিটি ফাইল সর্বোচ্চ ২০ MB হতে পারে।"
                />
                <Message
                    text="Choose who takes over 2 tender documents."
                    en="This member is responsible for tender documents (and may also carry open tasks, named the same way). Pick another active member of the team in the box the dialog offers, and their responsibilities and work transfer to that person in the same step."
                    bn="এই সদস্য টেন্ডার ডকুমেন্টের দায়িত্বে আছেন (এবং হয়তো চলমান টাস্কও বহন করছেন, একই ভাবে উল্লেখ করা হয়)। ডায়ালগের বক্স থেকে টিমের আরেকজন সক্রিয় সদস্য বেছে নিন, তাঁর দায়িত্ব ও কাজ একই ধাপে সেই ব্যক্তির কাছে চলে যাবে।"
                />
                <Message
                    text="Add another active member to the team before deactivating this one."
                    en="This member carries work that has to go to someone, but nobody else on the team is active right now. Add or activate another member first."
                    bn="এই সদস্যের কাছে কাজ আছে যা কাউকে না কাউকে দিতে হবে, কিন্তু এই মুহূর্তে টিমের আর কেউ সক্রিয় নেই। আগে আরেকজন সদস্য যোগ করুন বা সক্রিয় করুন।"
                />
                <Message
                    text="Tender products can be changed only while the project is Upcoming."
                    en="The project has moved on. The tender product list is read-only on every stage but Upcoming; move the project back to Upcoming to change it."
                    bn="প্রকল্পটি এগিয়ে গেছে। Upcoming ছাড়া সব ধাপে টেন্ডার পণ্যের তালিকা শুধু পড়া যায়; বদলাতে প্রকল্পটি Upcoming-এ ফিরিয়ে আনুন।"
                />
                <Message
                    text="Only the project manager or a member of the team can change the tender products."
                    en="Holding the permission is not enough: you must be the project manager or on this project's team. Ask the manager to add you under Team, or ask a team member to make the change."
                    bn="অনুমতি থাকাই যথেষ্ট নয়: আপনাকে প্রকল্প ম্যানেজার বা এই প্রকল্পের টিমের সদস্য হতে হবে। ম্যানেজারকে Team-এ আপনাকে যোগ করতে বলুন, অথবা টিমের কোনো সদস্যকে দিয়ে বদলান।"
                />
                <Message
                    text="Choose an active product."
                    en="The product is inactive, deleted or belongs to another company, so it cannot be put on a new line — which is also why an inactive product is not offered in the Product box at all. Activate it in Projects → Settings → Products, or choose another. A line that already has it keeps it, and still shows it, when you edit that line."
                    bn="পণ্যটি নিষ্ক্রিয়, মোছা, অথবা অন্য কোম্পানির, তাই নতুন লাইনে দেওয়া যায় না — এজন্যই Product ঘরে নিষ্ক্রিয় পণ্য দেখায় না। Projects → Settings → Products-এ সক্রিয় করুন, অথবা অন্যটি বাছুন। যে লাইনে আগে থেকেই আছে সেটি সম্পাদনার সময়ও দেখায় ও থেকে যায়।"
                />
                <Message
                    text="A quantity in Pieces must be a whole number."
                    en="The unit allows no decimals. Enter a whole number, or choose a unit that takes decimals (the dialog shows how many under the Quantity field). The unit's own decimal places are set in Projects → Settings → Units of Measure."
                    bn="এই একক দশমিক নেয় না। পূর্ণ সংখ্যা দিন, অথবা দশমিক নেয় এমন একক বাছুন (Quantity ঘরের নিচে কয় ঘর চলবে তা লেখা থাকে)। এককের দশমিক ঘর ঠিক হয় Projects → Settings → Units of Measure-এ।"
                />
                <Message
                    text="The estimated unit price must be zero or more, with at most 2 decimal places."
                    en="Enter the price per single unit, without the currency sign or thousands separators, with at most two digits after the point. Leave it empty when no estimate is known yet."
                    bn="একক প্রতি দাম দিন — মুদ্রার চিহ্ন বা হাজারের কমা ছাড়া, দশমিকের পরে সর্বোচ্চ দুই অঙ্ক। আনুমানিক দাম জানা না থাকলে ঘরটি ফাঁকা রাখুন।"
                />
                <Message
                    text="A Completed project can only be moved by someone allowed to reopen projects."
                    en="Moving a project out of Completed or Cancelled is a reopen. Ask someone who holds the reopen permission."
                    bn="Completed বা Cancelled থেকে প্রকল্প সরানো একটি reopen। যাঁর reopen অনুমতি আছে তাঁকে বলুন।"
                />
            </GuideSection>

            <GuideSection kind="mistakes">
                <Callout
                    tone="info"
                    en="Deactivating a member never deletes the row — it moves to the Inactive section, and Activate brings it straight back with its role intact. The only way to remove the row entirely is the project's own permanent delete, which takes its whole team with it."
                    bn="সদস্যকে নিষ্ক্রিয় করলে সারিটি কখনো মুছে যায় না — এটি Inactive অংশে চলে যায়, এবং Activate চাপলে তার ভূমিকাসহ সঙ্গে সঙ্গে ফিরে আসে। সারিটি সম্পূর্ণ মুছে ফেলার একমাত্র উপায় প্রকল্পের নিজের চিরস্থায়ী মোছা, যা তার পুরো টিমকেও নিয়ে যায়।"
                />
                <Callout
                    tone="warn"
                    en="Removing a tender document deletes it and every file uploaded to it from the server, for good. The History keeps the names, not the files."
                    bn="টেন্ডার ডকুমেন্ট বাদ দিলে সেটি ও তাতে আপলোড করা সব ফাইল সার্ভার থেকে চিরতরে মুছে যায়। History-তে নামগুলো থাকে, ফাইল থাকে না।"
                />
                <Callout
                    tone="info"
                    en="Tender papers are confidential: every time a file is opened or downloaded, the project's History records who did it. The files themselves are never reachable by a plain web address — only through this page, to people who may see the project."
                    bn="টেন্ডারের কাগজ গোপনীয়: ফাইল খোলা বা ডাউনলোড হলেই প্রকল্পের History-তে কে করলেন তা লেখা হয়। ফাইলগুলো সাধারণ ওয়েব ঠিকানায় কখনো পাওয়া যায় না — শুধু এই পেজ দিয়ে, যাঁরা প্রকল্পটি দেখতে পারেন তাঁদের জন্য।"
                />
                <Callout
                    tone="info"
                    en="The person responsible, and the project manager, are reminded through the bell three days before the deadline, on the day, and every day after it while a document still has no file. The reminders stop once a file is uploaded or the project leaves Upcoming."
                    bn="কোনো ডকুমেন্টে ফাইল না থাকলে দায়িত্বপ্রাপ্ত ব্যক্তি ও প্রকল্প ম্যানেজারকে শেষ তারিখের তিন দিন আগে, সেদিন, এবং তার পর প্রতিদিন বেল আইকনে মনে করিয়ে দেওয়া হয়। ফাইল আপলোড হলে বা প্রকল্প Upcoming ছেড়ে গেলে রিমাইন্ডার বন্ধ হয়।"
                />
                <Callout
                    tone="warn"
                    en="Removing a tender product line deletes it at once, with nothing to restore it from. The project's History keeps what it was."
                    bn="টেন্ডার পণ্যের লাইন বাদ দিলে সঙ্গে সঙ্গে মুছে যায়, ফিরিয়ে আনার কিছু নেই। লাইনটি কী ছিল তা প্রকল্পের History-তে থাকে।"
                />
                <Callout
                    tone="info"
                    en="A product or a unit that is on any tender product line cannot be deleted from Settings until those lines are removed. Deactivating it is allowed: it stops being offered for new lines, and the lines that have it keep it."
                    bn="কোনো টেন্ডার পণ্যের লাইনে থাকা পণ্য বা একক ওই লাইনগুলো সরানো পর্যন্ত Settings থেকে মোছা যায় না। নিষ্ক্রিয় করা যায়: তখন নতুন লাইনে আর দেখায় না, তবে যে লাইনে আছে সেখানে থেকে যায়।"
                />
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
