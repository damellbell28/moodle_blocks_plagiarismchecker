# 📊 Moodle Report: Gap Analysis (block_plagiarismchecker)

[![Moodle 4.x](https://img.shields.io/badge/Moodle-4.x-orange)](https://moodle.org)  
[![PHP](https://img.shields.io/badge/PHP-%3E%3D7.4-blue)](https://www.php.net/)  
[![License: All Rights Reserved](https://img.shields.io/badge/license-All%20Rights%20Reserved-red)](#-license)

The **Gap Analysis report** is a Moodle plugin that helps instructional designers and educators evaluate the **completeness and pedagogical effectiveness** of course content.  

It works by **securely extracting and aggregating course materials** and passing them to an external Large Language Model (LLM) or AI service for a **comprehensive curriculum audit**.

---

## ✨ Features

- 🔍 **Course Content Extraction** — Automatically gathers visible text from Moodle activities and files.  
- 🤖 **AI-Ready Prompts** — Generates structured prompts for external LLMs.  
- 📑 **File Support** — Extracts from PDF, DOCX, and HTML/HTM.  
- ⚡ **Stability Measures** — Skips oversized files (>50MB) to ensure performance.  
- 📊 **Gap Analysis** — Suggests activity types and external resources to fill learning gaps.  

---

## 🚀 Installation

This plugin follows the **standard Moodle installation process**.  
No manual Composer step is required — dependencies are included in the repository’s **vendor** folder.

1. **Download & Place Files**  
   Clone this repository or download the ZIP. Place the folder in report/plagiarismchecker

2. **Moodle Upgrade**  
Log in to Moodle as an administrator and follow the standard **administrative upgrade** process.

---

## ⚙️ Content Extraction

The helper file (`helper.php`) securely extracts text from course resources.

### Supported & Excluded Files

| Status    | File Types                       | Notes                                                                 |
|-----------|----------------------------------|----------------------------------------------------------------------|
| ✅ Supported | PDF, DOCX, HTML/HTM              | Extracted using PHP libraries (Smalot, PhpWord).                      |
| ❌ Excluded  | DOC (old), Excel, PowerPoint, XML, TXT, MD, Images, Videos | Filtered out in helper.php          |

### Stability Measures

- **File Size Limit**: Files larger than **50MB** are skipped automatically.

---

## 📝 Usage

1. **Access the Report**  
Go to the desired Moodle course.  
In the **Course Administration menu**, navigate to:  
Reports → Gap Analysis.

2. **Preview Extracted Content**  
Click the **Preview Content** button to review all extracted course materials (Pages, Labels, Assignments, PDFs, DOCXs, SCORM, etc.) before analysis.

3. **Run Information Gap Analysis**  
When ready, click the **Run Gap Analysis** button.  
The plugin will generate a complete AI prompt, securely send it to the configured LLM service, and process the response.

4. **View Curriculum Gaps**  
The analyzed results are displayed directly on the page, showing:  
- Identified curriculum gaps  
- Suggested Moodle activity types for remediation  
- Relevant external resource links

---

## 📸 Screenshots

- **Preview Interface**  
![Gap Analysis Preview Screenshot](image.png)

- **AI Report Example**  
![alt text](image-1.png)

---

## 👤 Credits

- **Author**: PowerTrain, Inc.  
- **Moodle Version**: 4.x  
- **License**: All Rights Reserved  

---

## 📚 Included Third-Party Libraries

This plugin bundles the following libraries:

- [smalot/pdfparser](https://github.com/smalot/pdfparser)  
- [phpoffice/phpword](https://github.com/PHPOffice/PHPWord)  

---
