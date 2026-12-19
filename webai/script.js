// ข้อมูลคำถามและการแม็พ
const QUESTIONS = [
  // ตรรกะ-คำนวณ (5 ข้อ)
  {
    id: 1,
    text: "ฉันชอบแก้โจทย์คณิตศาสตร์และปัญหาที่ต้องใช้ตรรกะ",
    group: "logic",
  },
  { id: 2, text: "ฉันสนใจการจัดการข้อมูลและการทำบัญชี", group: "logic" },
  { id: 3, text: "ฉันชอบวิเคราะห์ตัวเลขและหาแนวโน้ม", group: "logic" },
  { id: 4, text: "ฉันมีความแม่นยำในการคำนวณและตรวจสอบ", group: "logic" },
  { id: 5, text: "ฉันสนใจระบบการจัดการและโลจิสติกส์", group: "logic" },

  // ศิลปะ-ออกแบบ (5 ข้อ)
  { id: 6, text: "ฉันชอบวาดรูปและสร้างสรรค์งานศิลปะ", group: "art" },
  { id: 7, text: "ฉันสนใจการออกแบบและตกแต่ง", group: "art" },
  { id: 8, text: "ฉันมีความคิดสร้างสรรค์และจินตนาการดี", group: "art" },
  { id: 9, text: "ฉันชอบการออกแบบเสื้อผ้าและแฟชั่น", group: "art" },
  { id: 10, text: "ฉันสนใจคอมพิวเตอร์กราฟิกและการออกแบบดิจิทัล", group: "art" },

  // เทคโนโลยี (5 ข้อ)
  { id: 11, text: "ฉันชอบเล่นและเรียนรู้เทคโนโลยีใหม่ ๆ", group: "tech" },
  { id: 12, text: "ฉันสนใจการเขียนโปรแกรมและพัฒนาแอป", group: "tech" },
  { id: 13, text: "ฉันชอบแก้ไขปัญหาทางเทคนิค", group: "tech" },
  { id: 14, text: "ฉันสนใจธุรกิจออนไลน์และดิจิทัล", group: "tech" },
  { id: 15, text: "ฉันชอบศึกษาระบบคอมพิวเตอร์และเครือข่าย", group: "tech" },

  // การบริการ (5 ข้อ)
  { id: 16, text: "ฉันชอบดูแลและให้บริการผู้อื่น", group: "service" },
  { id: 17, text: "ฉันสนใจงานโรงแรมและการต้อนรับ", group: "service" },
  { id: 18, text: "ฉันชอบการท่องเที่ยวและแนะนำสถานที่", group: "service" },
  { id: 19, text: "ฉันสนใจการทำอาหารและโภชนาการ", group: "service" },
  { id: 20, text: "ฉันมีความอดทนและใจเย็นในการให้บริการ", group: "service" },

  // การสื่อสาร-การตลาด (5 ข้อ)
  { id: 21, text: "ฉันชอบพูดคุยและนำเสนอต่อหน้าคน", group: "marketing" },
  { id: 22, text: "ฉันสนใจการโฆษณาและประชาสัมพันธ์", group: "marketing" },
  { id: 23, text: "ฉันชอบเขียนและสร้างเนื้อหา", group: "marketing" },
  { id: 24, text: "ฉันสนใจการตลาดออนไลน์และโซเชียลมีเดีย", group: "marketing" },
  { id: 25, text: "ฉันมีความสามารถในการโน้มน้าวใจผู้อื่น", group: "marketing" },

  // ผู้ประกอบการ-ธุรกิจ (5 ข้อ)
  { id: 26, text: "ฉันชอบคิดแผนธุรกิจและหาโอกาสใหม่", group: "business" },
  { id: 27, text: "ฉันสนใจการขายและการค้า", group: "business" },
  { id: 28, text: "ฉันมีความกล้าเสี่ยงและตัดสินใจเร็ว", group: "business" },
  { id: 29, text: "ฉันชอบการจัดการทีมและเป็นผู้นำ", group: "business" },
  { id: 30, text: "ฉันสนใจการลงทุนและการเงิน", group: "business" },

  // คหกรรม-งานฝีมือ (5 ข้อ)
  { id: 31, text: "ฉันชอบทำงานฝีมือและสิ่งของใช้ในบ้าน", group: "homecraft" },
  { id: 32, text: "ฉันสนใจการจัดการบ้านและครอบครัว", group: "homecraft" },
  { id: 33, text: "ฉันชอบเย็บปักถักร้อยและงานประดิษฐ์", group: "homecraft" },
  { id: 34, text: "ฉันสนใจการทำอาหารและขนมไทย", group: "homecraft" },
  { id: 35, text: "ฉันชอบการดูแลสุขภาพและโภชนาการ", group: "homecraft" },

  // บุคลิกภาพ-เจตคติ (5 ข้อ - ไม่นับคะแนนหลัก)
  {
    id: 36,
    text: "ฉันเป็นคนมีระเบียบและชอบความเป็นระบบ",
    group: "personality",
  },
  {
    id: 37,
    text: "ฉันชอบทำงานเป็นทีมมากกว่าทำงานคนเดียว",
    group: "personality",
  },
  { id: 38, text: "ฉันมีความอดทนและไม่ย่อท้อต่ออุปสรรค", group: "personality" },
  { id: 39, text: "ฉันชอบเรียนรู้สิ่งใหม่ ๆ อยู่เสมอ", group: "personality" },
  { id: 40, text: "ฉันมีความรับผิดชอบและทำงานตรงเวลา", group: "personality" },
];

// การแม็พกลุ่มคำถาม
const GROUP_MAP = {
  logic: [1, 2, 3, 4, 5],
  art: [6, 7, 8, 9, 10],
  tech: [11, 12, 13, 14, 15],
  service: [16, 17, 18, 19, 20],
  marketing: [21, 22, 23, 24, 25],
  business: [26, 27, 28, 29, 30],
  homecraft: [31, 32, 33, 34, 35],
  personality: [36, 37, 38, 39, 40],
};

// การแนะนำสาขา
const RECOMMEND = {
  "ตรรกะ–คำนวณ": ["การบัญชี", "การจัดการโลจิสติกส์", "เทคโนโลยีสารสนเทศ"],
  "ศิลปะ–ออกแบบ": [
    "จิตรกรรม",
    "ออกแบบ",
    "คอมพิวเตอร์กราฟิก",
    "แฟชั่นและสิ่งทอ",
  ],
  เทคโนโลยี: [
    "เทคโนโลยีสารสนเทศ",
    "เทคโนโลยีธุรกิจดิจิทัล",
    "คอมพิวเตอร์ธุรกิจ",
  ],
  การบริการ: ["การโรงแรม", "การท่องเที่ยว", "อาหารและโภชนาการ"],
  "การสื่อสาร–การตลาด": ["การตลาด", "ประชาสัมพันธ์/ดิจิทัล"],
  "ผู้ประกอบการ–ธุรกิจ": ["ธุรกิจค้าปลีก", "การจัดการโลจิสติกส์", "การตลาด"],
  "คหกรรม–งานฝีมือ": ["คหกรรมศาสตร์", "อาหารและโภชนาการ", "แฟชั่นและสิ่งทอ"],
};

// ชื่อกลุ่มภาษาไทย
const GROUP_NAMES = {
  logic: "ตรรกะ–คำนวณ",
  art: "ศิลปะ–ออกแบบ",
  tech: "เทคโนโลยี",
  service: "การบริการ",
  marketing: "การสื่อสาร–การตลาด",
  business: "ผู้ประกอบการ–ธุรกิจ",
  homecraft: "คหกรรม–งานฝีมือ",
  personality: "บุคลิกภาพ–เจตคติ",
};

// ตัวแปรสำหรับเก็บข้อมูล
let answers = {};
let profile = {};

// โหลดข้อมูลจาก localStorage เมื่อเริ่มต้น
function loadData() {
  const savedProfile = localStorage.getItem("apt_v1_profile");
  const savedAnswers = localStorage.getItem("apt_v1_answers");

  if (savedProfile) {
    profile = JSON.parse(savedProfile);
    document.getElementById("fullName").value = profile.fullName || "";
    document.getElementById("classRoom").value = profile.classRoom || "";
    document.getElementById("dreamJob").value = profile.dreamJob || "";
    document.getElementById("email").value = profile.email || "";
  }

  if (savedAnswers) {
    answers = JSON.parse(savedAnswers);
  }
}

// สร้างคำถาม
function renderQuestions() {
  const container = document.getElementById("questionsContainer");
  const groups = {};
  answers = {};
  container.innerHTML = "";

  // จัดกลุ่มคำถาม
  QUESTIONS.forEach((q) => {
    if (!groups[q.group]) groups[q.group] = [];
    groups[q.group].push(q);
  });

  let html = "";
  Object.keys(groups).forEach((groupKey) => {
    const groupName = GROUP_NAMES[groupKey];
    html += `<div class="question-group">
                    <div class="group-header">${groupName}</div>`;

    groups[groupKey].forEach((question) => {
      html += `<div class="question-item">
                        <div class="question-text">${question.id}. ${
        question.text
      }</div>
                        <div class="answer-area">
                            <div class="score-chips">
                                ${[1, 2, 3, 4, 5]
                                  .map(
                                    (score) =>
                                      `<div class="score-chip" draggable="true" 
                                          data-score="${score}" 
                                          onclick="selectScore(${question.id}, ${score})"
                                          onkeydown="handleChipKeydown(event, ${question.id}, ${score})"
                                          tabindex="0">${score}</div>`
                                  )
                                  .join("")}
                            </div>
                            <div class="drop-zone" 
                                 data-question="${question.id}"
                                 onclick="clearAnswer(${question.id})"
                                 onkeydown="handleDropKeydown(event, ${
                                   question.id
                                 })"
                                 tabindex="0"
                                 role="button"
                                 aria-label="ช่องตอบสำหรับข้อ ${question.id}">
                                ${
                                  answers[question.id]
                                    ? `<div class="dropped-score">${
                                        answers[question.id]
                                      }</div>`
                                    : "?"
                                }
                            </div>
                        </div>
                        <div class="scale-labels">
                            <span>ไม่เห็นด้วยเลย</span>
                            <span>เห็นด้วยมาก</span>
                        </div>
                    </div>`;
    });
    html += "</div>";
  });

  container.innerHTML = html;
  setupDragAndDrop();
  updateProgress();
}

// ตั้งค่า Drag and Drop
function setupDragAndDrop() {
  const chips = document.querySelectorAll(".score-chip");
  const dropZones = document.querySelectorAll(".drop-zone");

  chips.forEach((chip) => {
    chip.addEventListener("dragstart", handleDragStart);
    chip.addEventListener("dragend", handleDragEnd);
  });

  dropZones.forEach((zone) => {
    zone.addEventListener("dragover", handleDragOver);
    zone.addEventListener("drop", handleDrop);
    zone.addEventListener("dragleave", handleDragLeave);
  });
}

// จัดการ Drag Start
function handleDragStart(e) {
  e.dataTransfer.setData("text/plain", e.target.dataset.score);
  e.target.classList.add("dragging");
}

// จัดการ Drag End
function handleDragEnd(e) {
  e.target.classList.remove("dragging");
}

// จัดการ Drag Over
function handleDragOver(e) {
  e.preventDefault();
  e.target.classList.add("drag-over");
}

// จัดการ Drag Leave
function handleDragLeave(e) {
  e.target.classList.remove("drag-over");
}

// จัดการ Drop
function handleDrop(e) {
  e.preventDefault();
  e.target.classList.remove("drag-over");

  const score = parseInt(e.dataTransfer.getData("text/plain"));
  const questionId = parseInt(e.target.dataset.question);

  setAnswer(questionId, score);
}

// เลือกคะแนนด้วยการแตะ (สำหรับมือถือ)
function selectScore(questionId, score) {
  setAnswer(questionId, score);
}

// ตั้งค่าคำตอบ
function setAnswer(questionId, score) {
  answers[questionId] = score;

  const dropZone = document.querySelector(`[data-question="${questionId}"]`);
  dropZone.innerHTML = `<div class="dropped-score success-animation">${score}</div>`;
  dropZone.classList.add("filled");

  // เล่นเสียงตอบ
  playSound("answer");

  updateProgress();
  saveToLocalStorage();
}

// ล้างคำตอบ
function clearAnswer(questionId) {
  delete answers[questionId];

  const dropZone = document.querySelector(`[data-question="${questionId}"]`);
  dropZone.innerHTML = "?";
  dropZone.classList.remove("filled");

  updateProgress();
  saveToLocalStorage();
}

// อัพเดทความคืบหน้า
function updateProgress() {
  const totalQuestions = QUESTIONS.length;
  const answeredQuestions = Object.keys(answers).length;
  const percentage = Math.round((answeredQuestions / totalQuestions) * 100);

  document.getElementById("progressFill").style.width = percentage + "%";
  document.getElementById(
    "progressText"
  ).textContent = `ตอบแล้ว ${answeredQuestions}/${totalQuestions} ข้อ (${percentage}%)`;
}

// บันทึกข้อมูลลง localStorage
function saveToLocalStorage() {
  localStorage.setItem("apt_v1_answers", JSON.stringify(answers));
}

// บันทึกชั่วคราว
function saveDraft() {
  saveProfile();
  saveToLocalStorage();
  alert("บันทึกข้อมูลเรียบร้อยแล้ว");
}

// บันทึกข้อมูลส่วนตัว
function saveProfile() {
  profile = {
    fullName: document.getElementById("fullName").value,
    classRoom: document.getElementById("classRoom").value,
    dreamJob: document.getElementById("dreamJob").value,
    email: document.getElementById("email").value,
  };
  localStorage.setItem("apt_v1_profile", JSON.stringify(profile));
}

// ล้างคำตอบทั้งหมด
function clearAnswers() {
  if (confirm("คุณต้องการล้างคำตอบทั้งหมดใช่หรือไม่?")) {
    answers = {};
    localStorage.removeItem("apt_v1_answers");
    localStorage.removeItem("apt_v1_result");
    renderQuestions();
  }
}

// คำนวณผลลัพธ์
function calculateResults() {
  // ตรวจสอบข้อมูลส่วนตัว
  const fullName = document.getElementById("fullName").value.trim();
  const classRoom = document.getElementById("classRoom").value.trim();

  if (!fullName || !classRoom) {
    alert("กรุณากรอกชื่อ-นามสกุล และ สถานศึกษา");
    return;
  }

  // ตรวจสอบคำตอบ
  //const totalQuestions = QUESTIONS.length;
  //const answeredQuestions = Object.keys(answers).length;

  //if (answeredQuestions < totalQuestions) {
  //    alert(`กรุณาตอบคำถามให้ครบทั้ง ${totalQuestions} ข้อ (ตอบแล้ว ${answeredQuestions} ข้อ)`);
  //     return;
  //}

  saveProfile();

  // คำนวณคะแนนรายกลุ่ม
  const scores = {};
  Object.keys(GROUP_MAP).forEach((group) => {
    if (group === "personality") return; // ไม่นับคะแนนบุคลิกภาพ

    scores[group] = 0;
    GROUP_MAP[group].forEach((questionId) => {
      scores[group] += answers[questionId] || 0;
    });
  });

  // หากลุ่มที่มีคะแนนสูงสุด
  const maxScore = Math.max(...Object.values(scores));
  const topGroups = Object.keys(scores).filter(
    (group) => scores[group] === maxScore
  );

  alert(maxScore + " " + topGroups);
  // รวมสาขาที่แนะนำ
  const recommendedMajors = new Set();
  topGroups.forEach((group) => {
    const groupName = GROUP_NAMES[group];
    if (RECOMMEND[groupName]) {
      RECOMMEND[groupName].forEach((major) => recommendedMajors.add(major));
    }
  });

  // แสดงผลลัพธ์
  displayResults(scores, Array.from(recommendedMajors), topGroups);

  // บันทึกผลลัพธ์
  const result = {
    profile,
    scores,
    recommendedMajors: Array.from(recommendedMajors),
    topGroups,
    timestamp: new Date().toISOString(),
  };
  localStorage.setItem("apt_v1_result", JSON.stringify(result));
}

// สร้างกิจกรรมล่าสุด
function renderRecentActivity() {
  const container = document.getElementById("activityList");
  if (!container) return;

  container.innerHTML = "";

  DASHBOARD_DATA.recentActivity.forEach((activity) => {
    const item = document.createElement("div");
    item.className = "activity-item";

    item.innerHTML = `
                    <div class="activity-icon">${activity.icon}</div>
                    <div class="activity-content">
                        <div class="activity-text">${activity.text}</div>
                        <div class="activity-time">${activity.time}</div>
                    </div>
                `;

    container.appendChild(item);
  });
}

// สร้างอันดับ Top 3 สาขาแนะนำ
function renderTopRankings(scores, topGroups) {
  const container = document.getElementById("topRankings");
  if (!container) return;

  // คำนวณคะแนนและจัดอันดับ
  const rankings = [];
  Object.keys(scores).forEach((group) => {
    const score = scores[group];
    const groupName = GROUP_NAMES[group];
    const majors = RECOMMEND[groupName] || [];

    if (majors.length > 0) {
      rankings.push({
        group,
        groupName,
        score,
        percentage: Math.round((score / 25) * 100),
        majors: majors.slice(0, 2), // เอาแค่ 2 สาขาแรก
        description: getAptitudeDescription(group, score),
      });
    }
  });

  // จัดเรียงตามคะแนน
  rankings.sort((a, b) => b.score - a.score);

  // แสดงผล Top 3
  container.innerHTML = "";
  rankings.slice(0, 3).forEach((rank, index) => {
    const item = document.createElement("div");
    item.className = "ranking-item";

    item.innerHTML = `
                    <div class="ranking-medal medal-${index + 1}">${
      index + 1
    }</div>
                    <div class="ranking-content">
                        <div class="ranking-major">${rank.majors.join(
                          " • "
                        )}</div>
                        <div class="ranking-description">${
                          rank.description
                        }</div>
                    </div>
                    <div class="ranking-score">
                        <div class="ranking-percentage">${
                          rank.percentage
                        }%</div>
                        <div class="ranking-label">ความเหมาะสม</div>
                    </div>
                `;

    container.appendChild(item);
  });
}

// แสดงผลลัพธ์
function displayResults(scores, recommendedMajors, topGroups) {
  // แสดงสาขาที่แนะนำ
  const majorsContainer = document.getElementById("recommendedMajors");
  majorsContainer.innerHTML = recommendedMajors
    .map((major) => `<span class="major-tag bounce-in">${major}</span>`)
    .join("");

  // สร้างกราฟ
  createRadarChart(scores);
  createBarChart(scores);

  // แสดงคะแนนรายกลุ่ม
  const scoreContainer = document.getElementById("scoreBreakdown");
  let scoreHtml = "";
  Object.keys(scores).forEach((group) => {
    const score = scores[group];
    const level = getScoreLevel(score);
    scoreHtml += `
                    <div class="score-item fade-in">
                        <div class="score-value">${score}/25</div>
                        <div class="score-label">${GROUP_NAMES[group]}</div>
                        <div style="color: #666; font-size: 12px;">${level}</div>
                    </div>
                `;
  });
  scoreContainer.innerHTML = scoreHtml;

  // สร้างอันดับ Top 3
  renderTopRankings(scores, topGroups);

  // แสดงคำแนะนำ
  const adviceContainer = document.getElementById("adviceText");
  const topGroupNames = topGroups.map((group) => GROUP_NAMES[group]);
  adviceContainer.innerHTML = generateAdvice(topGroupNames);

  // อัพเดทสถิติ Dashboard
  updateDashboardStats();

  // เล่นเสียงเสร็จสิ้น
  playSound("complete");

  // แสดงส่วนผลลัพธ์
  document.getElementById("results-section").classList.add("show");
  document
    .getElementById("results-section")
    .scrollIntoView({ behavior: "smooth" });
}

// สร้างคำอธิบายความถนัด
function getAptitudeDescription(group, score) {
  const descriptions = {
    logic:
      "คุณมีความสามารถด้านการคิดเชิงตรรกะและการคำนวณที่ดีเยี่ยม เหมาะกับงานที่ต้องใช้ความแม่นยำ",
    art: "คุณมีความคิดสร้างสรรค์และความสามารถด้านศิลปะที่โดดเด่น เหมาะกับงานออกแบบและสร้างสรรค์",
    tech: "คุณมีความสนใจและความสามารถด้านเทคโนโลยีสูง เหมาะกับยุคดิจิทัลและนวัตกรรม",
    service:
      "คุณมีจิตใจในการให้บริการและดูแลผู้อื่น เหมาะกับงานที่ต้องสัมผัสลูกค้า",
    marketing:
      "คุณมีความสามารถด้านการสื่อสารและการตลาดที่ดี เหมาะกับงานขายและประชาสัมพันธ์",
    business:
      "คุณมีจิตวิญญาณของผู้ประกอบการ เหมาะกับการทำธุรกิจและการบริหารจัดการ",
    homecraft:
      "คุณมีความสามารถด้านงานฝีมือและการจัดการบ้าน เหมาะกับงานที่ต้องใช้ความประณีต",
  };

  const level = getScoreLevel(score);
  return descriptions[group] + ` (ระดับความถนัด: ${level})`;
}

const DASHBOARD_DATA = {
  totalUsers: 1247,
  todayUsers: 23,
  completionRate: 94,
  avgScore: 18.5,
  popularMajors: [
    { name: "เทคโนโลยีสารสนเทศ", count: 312, percentage: 25.0, icon: "💻" },
    { name: "การตลาด", count: 287, percentage: 23.0, icon: "📢" },
    { name: "การบัญชี", count: 234, percentage: 18.8, icon: "🧮" },
    { name: "คอมพิวเตอร์กราฟิก", count: 198, percentage: 15.9, icon: "🎨" },
    { name: "การโรงแรม", count: 156, percentage: 12.5, icon: "🏨" },
    { name: "อาหารและโภชนาการ", count: 60, percentage: 4.8, icon: "🍳" },
  ],
  aptitudeDistribution: [
    { name: "เทคโนโลยี", count: 298, icon: "💻" },
    { name: "การสื่อสาร–การตลาด", count: 276, icon: "📢" },
    { name: "ตรรกะ–คำนวณ", count: 245, icon: "🧮" },
    { name: "ศิลปะ–ออกแบบ", count: 189, icon: "🎨" },
    { name: "การบริการ", count: 134, icon: "🏨" },
    { name: "ผู้ประกอบการ–ธุรกิจ", count: 78, icon: "💼" },
    { name: "คหกรรม–งานฝีมือ", count: 27, icon: "🏠" },
  ],
  recentActivity: [
    {
      text: "นักเรียนจาก ม.ปลายดาวร้อยเอ็ด ทำแบบทดสอบเสร็จสิ้น",
      time: "2 นาทีที่แล้ว",
      icon: "✅",
    },
    { text: "ผู้ใช้ใหม่เข้าสู่ระบบ", time: "5 นาทีที่แล้ว", icon: "👤" },
    {
      text: "นักเรียนจาก วิทยาลัยเทคนิคร้อยเอ็ด ดาวน์โหลด PDF",
      time: "8 นาทีที่แล้ว",
      icon: "📄",
    },
    {
      text: "ผู้ใช้สอบถาม RVC Buddy เกี่ยวกับสาขาการตลาด",
      time: "12 นาทีที่แล้ว",
      icon: "🤖",
    },
    {
      text: "นักเรียนจาก โรงเรียนร้อยเอ็ดวิทยาลัย ทำแบบทดสอบเสร็จสิ้น",
      time: "15 นาทีที่แล้ว",
      icon: "✅",
    },
  ],
};

// อัพเดทสถิติเมื่อมีผู้ทำแบบทดสอบใหม่
function updateDashboardStats() {
  // เพิ่มจำนวนผู้ทำแบบทดสอบ
  DASHBOARD_DATA.totalUsers++;
  DASHBOARD_DATA.todayUsers++;

  // อัพเดทหน้าจอ
  if (document.getElementById("totalUsers")) {
    document.getElementById("totalUsers").textContent =
      DASHBOARD_DATA.totalUsers.toLocaleString();
    document.getElementById("todayUsers").textContent =
      DASHBOARD_DATA.todayUsers;
  }

  // เพิ่มกิจกรรมใหม่
  const newActivity = {
    text: `${profile.fullName || "ผู้ใช้"} จาก ${
      profile.classRoom || "ไม่ระบุ"
    } ทำแบบทดสอบเสร็จสิ้น`,
    time: "เมื่อสักครู่",
    icon: "✅",
  };

  DASHBOARD_DATA.recentActivity.unshift(newActivity);
  DASHBOARD_DATA.recentActivity = DASHBOARD_DATA.recentActivity.slice(0, 5); // เก็บแค่ 5 รายการ

  // อัพเดทกิจกรรมล่าสุด
  renderRecentActivity();
}

// ประเมินระดับคะแนน
function getScoreLevel(score) {
  if (score >= 21) return "ถนัดมาก";
  if (score >= 16) return "ถนัด";
  if (score >= 11) return "ปานกลาง";
  if (score >= 6) return "ต่ำ";
  return "ต่ำมาก";
}

// สร้างคำแนะนำ
function generateAdvice(topGroups) {
  const adviceMap = {
    "ตรรกะ–คำนวณ":
      "คุณมีความสามารถด้านการคิดเชิงตรรกะและการคำนวณ แนะนำให้พัฒนาทักษะด้านการวิเคราะห์ข้อมูลและการใช้โปรแกรมคอมพิวเตอร์",
    "ศิลปะ–ออกแบบ":
      "คุณมีความคิดสร้างสรรค์และความสามารถด้านศิลปะ แนะนำให้ฝึกฝนทักษะการออกแบบและศึกษาเทรนด์ใหม่ ๆ",
    เทคโนโลยี:
      "คุณมีความสนใจด้านเทคโนโลจี แนะนำให้เรียนรู้การเขียนโปรแกรมและติดตามเทคโนโลยีใหม่",
    การบริการ:
      "คุณมีจิตใจในการให้บริการ แนะนำให้พัฒนาทักษะการสื่อสารและการดูแลลูกค้า",
    "การสื่อสาร–การตลาด":
      "คุณมีความสามารถด้านการสื่อสารและการตลาด แนะนำให้พัฒนาทักษะการนำเสนอและการใช้สื่อดิจิทัล",
    "ผู้ประกอบการ–ธุรกิจ":
      "คุณมีจิตวิญญาณของผู้ประกอบการ แนะนำให้ศึกษาการบริหารธุรกิจและการลงทุน",
    "คหกรรม–งานฝีมือ":
      "คุณมีความสามารถด้านงานฝีมือ แนะนำให้พัฒนาทักษะการทำงานด้วยมือและการจัดการบ้าน",
  };

  if (topGroups.length === 1) {
    return adviceMap[topGroups[0]] || "แนะนำให้พัฒนาตนเองในด้านที่สนใจ";
  } else {
    return `คุณมีความถนัดหลากหลายใน ${topGroups.join(
      ", "
    )} แนะนำให้เลือกสาขาที่รวมความสามารถหลายด้านเข้าด้วยกัน`;
  }
}

// พิมพ์ผลลัพธ์
function printResults() {
  // ตรวจสอบว่ามีผลลัพธ์หรือไม่
  const savedResult = localStorage.getItem("apt_v1_result");
  if (!savedResult) {
    alert("ไม่พบผลการทดสอบ กรุณาทำแบบทดสอบให้เสร็จสิ้นก่อน");
    return;
  }

  // เรียกใช้ฟังก์ชัน generatePDF เพื่อแสดงหน้าพิมพ์
  generatePDF();
}

// เริ่มทำแบบทดสอบใหม่
function restartTest() {
  if (confirm("คุณต้องการเริ่มทำแบบทดสอบใหม่ใช่หรือไม่?")) {
    // answers = {};
    localStorage.removeItem("apt_v1_answers");
    localStorage.removeItem("apt_v1_result");
    window.location = ".";
  }
}

// จัดการคีย์บอร์ดสำหรับชิปคะแนน
function handleChipKeydown(event, questionId, score) {
  if (event.key === "Enter" || event.key === " ") {
    event.preventDefault();
    selectScore(questionId, score);
  }
}

// จัดการคีย์บอร์ดสำหรับ drop zone
function handleDropKeydown(event, questionId) {
  if (event.key === "Enter" || event.key === " ") {
    event.preventDefault();
    clearAnswer(questionId);
  }
}

// เปลี่ยนคอนทราสต์
function toggleContrast() {
  document.body.classList.toggle("high-contrast");
}

// เปลี่ยนขนาดตัวอักษร
function toggleTextSize() {
  document.body.classList.toggle("large-text");
}

// เริ่มแบบทดสอบ
function startTest() {
  document.getElementById("landingPage").classList.add("hidden");
  document.getElementById("testSection").classList.add("show");
  document.getElementById("testSection").scrollIntoView({ behavior: "smooth" });

  // เล่นเสียงเริ่มต้น
  playSound("start");
}

// กลับหน้าแรก
function backToLanding() {
  document.getElementById("testSection").classList.remove("show");
  document.getElementById("landingPage").classList.remove("hidden");
  document.getElementById("landingPage").scrollIntoView({ behavior: "smooth" });
}

// เล่นเสียง (จำลอง)
function playSound(type) {
  // สร้างเสียงด้วย Web Audio API
  const audioContext = new (window.AudioContext || window.webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();

  oscillator.connect(gainNode);
  gainNode.connect(audioContext.destination);

  switch (type) {
    case "start":
      oscillator.frequency.setValueAtTime(523.25, audioContext.currentTime); // C5
      oscillator.frequency.setValueAtTime(
        659.25,
        audioContext.currentTime + 0.1
      ); // E5
      break;
    case "answer":
      oscillator.frequency.setValueAtTime(440, audioContext.currentTime); // A4
      break;
    case "complete":
      oscillator.frequency.setValueAtTime(523.25, audioContext.currentTime); // C5
      oscillator.frequency.setValueAtTime(
        659.25,
        audioContext.currentTime + 0.1
      ); // E5
      oscillator.frequency.setValueAtTime(
        783.99,
        audioContext.currentTime + 0.2
      ); // G5
      break;
  }

  gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
  gainNode.gain.exponentialRampToValueAtTime(
    0.01,
    audioContext.currentTime + 0.3
  );

  oscillator.start(audioContext.currentTime);
  oscillator.stop(audioContext.currentTime + 0.3);
}

// สร้างกราฟเรดาร์
function createRadarChart(scores) {
  const svg = document.getElementById("radarChart");
  svg.innerHTML = "";

  const centerX = 200;
  const centerY = 200;
  const maxRadius = 150;
  const categories = Object.keys(scores);
  const maxScore = 25;

  // สร้างเส้นกริด
  for (let i = 1; i <= 5; i++) {
    const radius = (maxRadius / 5) * i;
    const circle = document.createElementNS(
      "http://www.w3.org/2000/svg",
      "circle"
    );
    circle.setAttribute("cx", centerX);
    circle.setAttribute("cy", centerY);
    circle.setAttribute("r", radius);
    circle.setAttribute("fill", "none");
    circle.setAttribute("stroke", "#e5e7eb");
    circle.setAttribute("stroke-width", "1");
    svg.appendChild(circle);
  }

  // สร้างเส้นแกน
  categories.forEach((category, index) => {
    const angle = (index * 2 * Math.PI) / categories.length - Math.PI / 2;
    const x = centerX + maxRadius * Math.cos(angle);
    const y = centerY + maxRadius * Math.sin(angle);

    const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
    line.setAttribute("x1", centerX);
    line.setAttribute("y1", centerY);
    line.setAttribute("x2", x);
    line.setAttribute("y2", y);
    line.setAttribute("stroke", "#e5e7eb");
    line.setAttribute("stroke-width", "1");
    svg.appendChild(line);

    // ป้ายชื่อ
    const text = document.createElementNS("http://www.w3.org/2000/svg", "text");
    const labelX = centerX + (maxRadius + 20) * Math.cos(angle);
    const labelY = centerY + (maxRadius + 20) * Math.sin(angle);
    text.setAttribute("x", labelX);
    text.setAttribute("y", labelY);
    text.setAttribute("text-anchor", "middle");
    text.setAttribute("dominant-baseline", "middle");
    text.setAttribute("font-size", "12");
    text.setAttribute("fill", "#374151");
    text.textContent = GROUP_NAMES[category];
    svg.appendChild(text);
  });

  // สร้างพื้นที่ข้อมูล
  let pathData = "";
  categories.forEach((category, index) => {
    const angle = (index * 2 * Math.PI) / categories.length - Math.PI / 2;
    const score = scores[category] || 0;
    const radius = (score / maxScore) * maxRadius;
    const x = centerX + radius * Math.cos(angle);
    const y = centerY + radius * Math.sin(angle);

    if (index === 0) {
      pathData += `M ${x} ${y}`;
    } else {
      pathData += ` L ${x} ${y}`;
    }

    // จุดข้อมูล
    const circle = document.createElementNS(
      "http://www.w3.org/2000/svg",
      "circle"
    );
    circle.setAttribute("cx", x);
    circle.setAttribute("cy", y);
    circle.setAttribute("r", "4");
    circle.setAttribute("fill", "#1e40af");
    svg.appendChild(circle);
  });
  pathData += " Z";

  const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
  path.setAttribute("d", pathData);
  path.setAttribute("fill", "rgba(30, 64, 175, 0.2)");
  path.setAttribute("stroke", "#1e40af");
  path.setAttribute("stroke-width", "2");
  svg.appendChild(path);
}

// สร้างกราฟแท่ง
function createBarChart(scores) {
  const container = document.getElementById("barChart");
  container.innerHTML = "";

  Object.keys(scores).forEach((group) => {
    const score = scores[group];
    const percentage = (score / 25) * 100;

    const barItem = document.createElement("div");
    barItem.className = "bar-item";

    barItem.innerHTML = `
                    <div class="bar-label">${GROUP_NAMES[group]}</div>
                    <div class="bar-container">
                        <div class="bar-fill" style="width: 0%"></div>
                    </div>
                    <div class="bar-value">${score}/25</div>
                `;

    container.appendChild(barItem);

    // แอนิเมชันแท่ง
    setTimeout(() => {
      const barFill = barItem.querySelector(".bar-fill");
      barFill.style.width = percentage + "%";
    }, 100);
  });
}

// สร้าง PDF
function generatePDF() {
  // ตรวจสอบว่ามีผลลัพธ์หรือไม่
  const savedResult = localStorage.getItem("apt_v1_result");
  if (!savedResult) {
    alert("ไม่พบผลการทดสอบ กรุณาทำแบบทดสอบให้เสร็จสิ้นก่อน");
    return;
  }

  const result = JSON.parse(savedResult);
  const { scores, recommendedMajors, topGroups } = result;

  // สร้างรายการสาขาที่แนะนำ
  const majorsHtml = recommendedMajors
    .map(
      (major) =>
        `<span style="display: inline-block; background: #1e40af; color: white; padding: 8px 16px; border-radius: 20px; margin: 5px; font-weight: 500;">${major}</span>`
    )
    .join("");

  // สร้างตารางคะแนน
  const scoresHtml = Object.keys(scores)
    .map((group) => {
      const score = scores[group];
      const level = getScoreLevel(score);
      return `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #e5e7eb;">
                        <div style="font-weight: 500;">${GROUP_NAMES[group]}</div>
                        <div style="text-align: right;">
                            <div style="font-size: 18px; font-weight: bold; color: #1e40af;">${score}/25</div>
                            <div style="font-size: 12px; color: #6b7280;">${level}</div>
                        </div>
                    </div>
                `;
    })
    .join("");

  // สร้างอันดับ Top 3
  const rankings = [];
  Object.keys(scores).forEach((group) => {
    const score = scores[group];
    const groupName = GROUP_NAMES[group];
    const majors = RECOMMEND[groupName] || [];

    if (majors.length > 0) {
      rankings.push({
        group,
        groupName,
        score,
        percentage: Math.round((score / 25) * 100),
        majors: majors.slice(0, 2),
        description: getAptitudeDescription(group, score),
      });
    }
  });

  rankings.sort((a, b) => b.score - a.score);

  const rankingsHtml = rankings
    .slice(0, 3)
    .map((rank, index) => {
      const medals = ["🥇", "🥈", "🥉"];
      return `
                    <div style="display: flex; align-items: center; padding: 15px; margin-bottom: 10px; border: 2px solid #e5e7eb; border-radius: 10px;">
                        <div style="font-size: 24px; margin-right: 15px;">${
                          medals[index]
                        }</div>
                        <div style="flex: 1;">
                            <div style="font-weight: bold; color: #1e40af; margin-bottom: 5px;">${rank.majors.join(
                              " • "
                            )}</div>
                            <div style="color: #6b7280; font-size: 14px;">${
                              rank.description
                            }</div>
                        </div>
                        <div style="text-align: right; color: #059669; font-weight: bold;">
                            <div style="font-size: 20px;">${
                              rank.percentage
                            }%</div>
                            <div style="font-size: 12px;">ความเหมาะสม</div>
                        </div>
                    </div>
                `;
    })
    .join("");

  // สร้างคำแนะนำ
  const topGroupNames = topGroups.map((group) => GROUP_NAMES[group]);
  const advice = generateAdvice(topGroupNames);

  // สร้างเนื้อหา PDF ในรูปแบบ HTML
  const pdfContent = `
                <div style="font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto;">
                    <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #1e40af; padding-bottom: 20px;">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTRgc3QNAMHyZ5nIRF2ATn9jOJCFG9vdmpaww&s" alt="โลโก้วิทยาลัยอาชีวศึกษาร้อยเอ็ด" style="width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 15px; display: block; box-shadow: 0 8px 20px rgba(30,64,175,0.3);" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #1e40af, #3b82f6); border-radius: 50%; margin: 0 auto 15px; display: none; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 24px;">ROI</div>
                        <h1 style="color: #1e40af; margin: 10px 0;">ผลการทดสอบความถนัดด้านอาชีพ</h1>
                        <h2 style="color: #374151; margin: 5px 0;">วิทยาลัยอาชีวศึกษาร้อยเอ็ด</h2>
                        <h3 style="color: #6b7280; margin: 5px 0;">"RVC Smart Career PR System"</h3>
                        <p style="color: #6b7280; font-style: italic;">ผู้จัดทำ: นางสาวสุภาดา คำตา (ครูแผนกเทคโนโลยีสารสนเทศ วิทยาลัยอาชีวศึกษาร้อยเอ็ด)</p>
                    </div>
                    
                    <div style="margin-bottom: 25px;">
                        <h3 style="color: #1e40af; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">ข้อมูลผู้ทำแบบทดสอบ</h3>
                        <p><strong>ชื่อ-นามสกุล:</strong> ${
                          result.profile.fullName || "ไม่ระบุ"
                        }</p>
                        <p><strong>สถานศึกษา:</strong> ${
                          result.profile.classRoom || "ไม่ระบุ"
                        }</p>
                        <p><strong>อาชีพในฝัน:</strong> ${
                          result.profile.dreamJob || "ไม่ระบุ"
                        }</p>
                        <p><strong>วันที่ทำแบบทดสอบ:</strong> ${new Date(
                          result.timestamp
                        ).toLocaleDateString("th-TH")}</p>
                    </div>
                    
                    <div style="margin-bottom: 25px;">
                        <h3 style="color: #1e40af; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">🏆 อันดับ 3 สาขาที่แนะนำสำหรับคุณ</h3>
                        ${rankingsHtml}
                    </div>
                    
                    <div style="margin-bottom: 25px;">
                        <h3 style="color: #1e40af; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">📚 สาขาวิชาที่เหมาะสม</h3>
                        <div style="text-align: center; padding: 15px;">
                            ${majorsHtml}
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 25px;">
                        <h3 style="color: #1e40af; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">📊 คะแนนความถนัดรายหมวด</h3>
                        <div style="border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
                            ${scoresHtml}
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 25px;">
                        <h3 style="color: #1e40af; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">💡 คำแนะนำสำหรับคุณ</h3>
                        <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 15px; color: #78350f; line-height: 1.6;">
                            ${advice}
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 12px;">
                        <p>วิทยาลัยอาชีวศึกษาร้อยเอ็ด | ระบบแนะแนวและประชาสัมพันธ์อัจฉริยะ "RVC Smart Career PR System"</p>
                        <p>สร้างเมื่อ: ${new Date().toLocaleString("th-TH")}</p>
                    </div>
                </div>
            `;
  // เปิดหน้าต่างใหม่และพิมพ์
  const printWindow = window.open("", "_blank");
  {
    printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>ผลการทดสอบความถนัด - ${result.profile.fullName}</title>
                    <style>
                        body { margin: 0; padding: 20px; font-family: Arial, sans-serif; }
                        @media print {
                            body { margin: 0; }
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    ${pdfContent}
                    <div class="no-print" style="text-align: center; margin-top: 20px;">
                        <button onclick="window.print()" style="background: #1e40af; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 16px; margin-right: 10px;">🖨️ พิมพ์ / บันทึก PDF</button>
                        <button onclick="window.close()" style="background: #6b7280; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 16px;">❌ ปิด</button>
                    </div>
                </body>
                </html>
            `);
    printWindow.document.close();
  }
}
