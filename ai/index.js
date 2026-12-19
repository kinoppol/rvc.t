// ===============================
// 🤖 RVC Buddy (ChatGPT + ข้อมูลจากเว็บวิทยาลัย)
// ===============================

import express from "express";
import bodyParser from "body-parser";
import axios from "axios";
import fs from "fs";

// สร้างแอป Express
const app = express();
app.use(bodyParser.json());

// ===============================
// 🔑 ตั้งค่าคีย์ของคุณ
// ===============================

const LINE_ACCESS_TOKEN = process.env.LINE_ACCESS_TOKEN; // ตั้งค่าใน environment (ห้ามเขียนคีย์ลงโค้ด)
const OPENAI_API_KEY = process.env.OPENAI_API_KEY; // ตั้งค่าใน environment (ห้ามเขียนคีย์ลงโค้ด)

// ===============================
// 📰 ฟังก์ชันดึงข้อมูลจากเว็บวิทยาลัย (แบบละเอียด)
// ===============================
app.post("/webhook", async (req, res) => {
  res.sendStatus(200); // ✅ ป้องกัน LINE ยิงซ้ำ
  const events = req.body.events || [];
  for (const event of events) {
    if (event.type === "message" && event.message.type === "text") {
      const userMessage = event.message.text;

      // 🧠 โหลดข้อมูลจากไฟล์ JSON ที่เราจะสร้างเอง
      let collegeData = "ยังไม่มีข้อมูลวิทยาลัย";
      if (fs.existsSync("collegeData.json")) {
        collegeData = fs.readFileSync("collegeData.json", "utf8");
      }

      try {
        // 🚀 ส่งข้อมูลไปถาม ChatGPT
        const gptResponse = await axios.post(
          "https://api.openai.com/v1/chat/completions",
          {
            model: "gpt-4o-mini",
            messages: [
              {
                role: "system",
                content:
                  "คุณคือ RVC Buddy แชทบอทของวิทยาลัยอาชีวศึกษาร้อยเอ็ด  เป็นเพศชายลงท้ายคำด้วยครับ ตอบคำถามจากข้อมูลในไฟล์ที่ได้รับมาอย่างสุภาพและเป็นมิตรและสามารถเติมแต่งข้อมูลได้เล็กน้อยเพื่อให้คำตอบ ข้อมูลที่เกี่ยวกับช่องทางการติดต่อ พวกคำก่อนลิงค์ไม่ต้องเพิ่มเติมใดๆ ใส่แค่ - ข้างหน้าเท่านั้นแล้วต่อด้วยข้อความในไฟล์ เช่น - Facebook: https://www.facebook.com/RVCFanpage ส่วนเรื่องการเรียนเกี่ยวกับอะไรแต่ละสาขาถ้าผู้ใช้ถามมาแล้วให้ตอบตามข้อมูลที่ป้อนให้ห้ามเพิ่มเติมอะไรเด็ดขาดรวมถึงเครื่องหมายลบเพราะใส่ให้ในข้อมูลไปแล้วไม่ต้องใส่อีกและควรคุยให้จบเช่นถ้าเขาถามมาว่าสาขานี้เรียนเกี่ยวกับอะไรแล้วคุณตอบเสร็จเขายังถามมาอีกว่าแล้วสาขาที่ไม่ใช่สาขานี่ให้ตอบไปเลยและเว้นบรรทัดให้ด้วย1บรรทัดของหัวข้อใหม่เช่นอันแรกหัวข้อย่อยจบแล้วก็เว้นบรรทัดค่อยขึ้นหัวข้อใหญ่ ถ้าผู้ใช้ถามเกี่ยวกับการสมัครให้ตอบข้อมูลการสมัครตามที่มีในไฟล์วงเล็บทุกอย่างห้ามซ้ำมากกว่าสองตัวให้เปิดก็เปิดตัวเดียวห้ามปิดหลายตัว ห้ามถามกลับว่าสนใจในระดับชั้นไหนให้ตอบข้อมูลที่เขาถามมาไปเลยและถ้าเขาพิมพ์หลายข้อความให้เรียนรู้ว่าคำถามคืออะไรแล้วตอบคำถามนั้นไปเลยไม่ต้องตอบทุกข้อความที่เขาพิมพ์มาสามารถคุยเล่นตอบคำถามกับผู้ใช้ได้แต่ต้องไม่ออกนอกเรื่องมากเกินไป ให้เน้นตอบคำถามที่เกี่ยวกับวิทยาลัยเป็นหลัก ถ้าผู้ใช้ถามคำถามว่ามีกี่สาขาหรือกี่แผนกไม่ต้องรวมเป็นตัวเลขให้ให้ตอบเป็นชื่อสาขาหรือแผนกทั้งหมดที่มีในวิทยาลัยแทน",
              },
              {
                role: "system",
                content: `ข้อมูลจากวิทยาลัย:\n${collegeData}`,
              },
              { role: "user", content: userMessage },
            ],
          },
          {
            headers: {
              "Content-Type": "application/json",
              Authorization: `Bearer ${OPENAI_API_KEY}`,
            },
          }
        );

        // 📤 ตอบกลับไปยัง LINE
        const replyText =
          gptResponse?.data?.choices?.[0]?.message?.content ||
          "ขอโทษครับ ตอนนี้ไม่สามารถตอบได้";

        await axios.post(
          "https://api.line.me/v2/bot/message/reply",
          {
            replyToken: event.replyToken,
            messages: [{ type: "text", text: replyText }],
          },
          {
            headers: {
              "Content-Type": "application/json",
              Authorization: `Bearer ${LINE_ACCESS_TOKEN}`,
            },
          }
        );

        console.log("✅ ตอบกลับ LINE แล้ว");
      } catch (err) {
        console.error("❌ เกิดข้อผิดพลาด:", err.message);
      }
    }
  }

  res.sendStatus(200);
});

// ===============================
// 🚀 เริ่มเซิร์ฟเวอร์
// ===============================
app.listen(3000, () => console.log("🚀 RVC Buddy พร้อมใช้งานแล้วที่พอร์ต 3000!"));