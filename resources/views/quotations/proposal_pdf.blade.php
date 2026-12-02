<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TRADEMARK REGISTRATION PROPOSAL</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            position: relative;
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        /* Watermark */
        .watermark {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            opacity: 0.15;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .watermark-text {
            font-size: 120px;
            font-weight: bold;
            color: rgba(0, 0, 0, 0.1);
            transform: rotate(-45deg);
            white-space: nowrap;
        }

        /* Background Image */
        .bg-image {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB4PSIwIiB5PSIwIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHg9IjAiIHk9IjAiIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNDAsIDI0MCwgMjQwLCAwLjEpIi8+PHJlY3QgeD0iMjAiIHk9IjIwIiB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIGZpbGw9InJnYmEoMjQwLCAyNDAsIDI0MCwgMC4xKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
            opacity: 0.05;
            z-index: -2;
        }

        /* Page container */
        .page-container {
            max-width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: white;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            position: relative;
            padding: 30mm 25mm;
            overflow: hidden;
            page-break-after: always;
        }

        /* Header styles */
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .header h1 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .company-name {
            font-size: 18px;
            color: #3498db;
            font-weight: bold;
            margin-bottom: 5px;
        }

        /* Contact info section */
        .contact-info {
            margin-bottom: 30px;
            padding: 15px;
            background: #f8f9fa;
            border-left: 4px solid #3498db;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .info-item {
            margin-bottom: 8px;
        }

        .info-label {
            font-weight: bold;
            color: #2c3e50;
            display: inline-block;
            width: 150px;
        }

        /* Content sections */
        .section {
            margin-bottom: 25px;
        }

        .section h2 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }

        .section h3 {
            font-size: 16px;
            color: #3498db;
            margin: 15px 0 10px 0;
        }

        /* Table styles */
        .table-container {
            overflow-x: auto;
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }

        th {
            background-color: #3498db;
            color: white;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        /* Lists */
        ul, ol {
            margin-left: 20px;
            margin-bottom: 15px;
        }

        li {
            margin-bottom: 8px;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
            font-size: 12px;
            color: #666;
        }

        /* Page numbers */
        .page-number {
            position: absolute;
            bottom: 15mm;
            right: 25mm;
            font-size: 12px;
            color: #666;
        }

        /* Specific page styles */
        .toc {
            margin: 20px 0;
        }

        .toc-item {
            margin-bottom: 8px;
            padding-left: 20px;
            position: relative;
        }

        .toc-item:before {
            content: "•";
            position: absolute;
            left: 0;
            color: #3498db;
        }

        /* Notes and warnings */
        .note {
            background-color: #fff8e1;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 15px 0;
            font-size: 14px;
        }

        .warning {
            background-color: #ffebee;
            border-left: 4px solid #f44336;
            padding: 15px;
            margin: 15px 0;
            font-size: 14px;
        }

        /* Logo styling */
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo h2 {
            font-size: 28px;
            color: #2c3e50;
            letter-spacing: 2px;
        }

        /* Responsive design */
        @media print {
            body {
                background: white;
            }
            
            .page-container {
                margin: 0;
                padding: 25mm 20mm;
                box-shadow: none;
                page-break-after: always;
            }
            
            .watermark {
                opacity: 0.1;
            }
            
            .bg-image {
                display: none;
            }
        }

        @media screen and (max-width: 768px) {
            .page-container {
                margin: 10px;
                padding: 20mm 15mm;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .watermark-text {
                font-size: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Image -->
    <div class="bg-image"></div>
    
    <!-- Watermark -->
    <div class="watermark">
        <div class="watermark-text">AIEQUE CONFIDENTIAL</div>
    </div>

    <!-- Page 1 -->
    <div class="page-container">
        <div class="logo">
            <h2>AIEQUE</h2>
        </div>
        
        <div class="header">
            <h1>TRADEMARK REGISTRATION PROPOSAL</h1>
            <div class="company-name">AIEQUE Trademark Services</div>
        </div>
        
        <div class="contact-info">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Contact Person:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Company Name:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Address & P.O. Box:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email ID:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date of Preparation:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">REF:</span>
                    <span>IQ/__/__/TM/Month/Number-2025</span>
                </div>
            </div>
        </div>
        
        <div class="page-number">01</div>
    </div>

    <!-- Page 2 -->
    <div class="page-container">
        <div class="header">
            <h2>TRADEMARK REGISTRATION PROPOSAL</h2>
        </div>
        
        <div class="section">
            <p><strong>Dear Sir</strong><br>
            <strong>Greetings!</strong><br>
            We thank you for enquiry, kindly find below trademark registration proposal for UAE.</p>
            
            <div style="margin: 20px 0; padding: 15px; background: #f0f7ff; border-left: 4px solid #3498db;">
                <p><strong>TRADEMARK:</strong> ________________</p>
                <p><strong>CLASS:</strong> ________________</p>
            </div>
        </div>
        
        <div class="section">
            <h2>CONTENTS</h2>
            <div class="toc">
                <div class="toc-item">01 Scope of Work</div>
                <div class="toc-item">02 Fees Schedule</div>
                <div class="toc-item">03 Time Frame and Fees</div>
                <div class="toc-item">04 Required Documents</div>
                <div class="toc-item">05 Fee Structure and Payments Terms</div>
                <div class="toc-item">06 Protection Period for UAE</div>
                <div class="toc-item">07 About Us</div>
            </div>
        </div>
        
        <div class="section">
            <p>Thank you for this opportunity and we look forward to your valued confirmation.</p>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">02</div>
    </div>

    <!-- Page 3 -->
    <div class="page-container">
        <div class="header">
            <h2>SCOPE OF WORK</h2>
        </div>
        
        <div class="section">
            <h3>TM STAGE 1 - Trademark Search</h3>
            <p>Comprehensive search to identify potential conflicts and assess registrability.</p>
            
            <h3>STAGE 2 - Filing of Application</h3>
            <ul>
                <li>Application submission</li>
                <li>Waiting for the initial decision</li>
                <li>Official Gazette Publication (30 days)</li>
            </ul>
            
            <h3>STAGE 3 - Final Registration</h3>
            <p>If no objections are raised within 30 days following the publication in the Official Gazette, the trademark will be eligible for registration. The final payment must be made to the government to receive the registration certificate.</p>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">03</div>
    </div>

    <!-- Page 4 -->
    <div class="page-container">
        <div class="header">
            <h2>FEES SCHEDULE</h2>
        </div>
        
        <div class="section">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>PROCESS</th>
                            <th>PRICES IN AED EXCLUDING VAT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>SEARCH</td>
                            <td>________________</td>
                        </tr>
                        <tr>
                            <td>REGISTRATION</td>
                            <td>________________</td>
                        </tr>
                        <tr>
                            <td>Initial Filing Amount (Govt)</td>
                            <td>________________</td>
                        </tr>
                        <tr>
                            <td>PROFESSIONAL FEES</td>
                            <td>________________</td>
                        </tr>
                        <tr>
                            <td>Final payment (Govt) for registering the mark and certificate – if no opposition</td>
                            <td>________________</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <h3>TOTAL REGISTRATION COSTS</h3>
            <div class="table-container">
                <table>
                    <tr>
                        <td><strong>Time Frame</strong></td>
                        <td>05 - 06 Months</td>
                    </tr>
                    <tr>
                        <td><strong>QUOTATION FOR</strong></td>
                        <td>ONE TRADEMARK FOR ONE CLASS ONLY</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">04</div>
    </div>

    <!-- Page 5 -->
    <div class="page-container">
        <div class="header">
            <h2>REQUIRED DOCUMENTS</h2>
        </div>
        
        <div class="section">
            <ul>
                <li>Passport, Visa & Emirates ID copy of authorized signatory</li>
                <li>Trade license copy of the applicant company</li>
                <li>Description of goods/services</li>
                <li>TRN/ VAT Certificate</li>
                <li>Digital Copy of the logos in jpeg format</li>
                <li>Memorandum of Association</li>
                <li>Internal Power of attorney between the partners in the company (if have)</li>
            </ul>
            
            <div class="note">
                <p><strong>Note 1:</strong> If the applicant is in UAE Notarized Power of Attorney
                We will prepare and provide the draft for notarization. The notarization cost shall be paid on actual basis</p>
            </div>
            
            <div class="note">
                <p><strong>Note 2:</strong> If the applicant or the applicant company is based in a foreign country, super legalization of the power of attorney will be required. The associated costs will be billed on an actual basis.</p>
            </div>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">05</div>
    </div>

    <!-- Page 6 -->
    <div class="page-container">
        <div class="header">
            <h2>FEE STRUCTURE & PAYMENT TERMS</h2>
        </div>
        
        <div class="section">
            <h3>STAGE 1 – Trademark Search (Optional)</h3>
            <ul>
                <li>A 100% advance payment of AED ______ is required</li>
            </ul>
            
            <h3>STAGE 2 – Filing of Application</h3>
            <ul>
                <li>Application preparation and submission will begin upon receipt of the Stage 2 payment.</li>
                <li>Initial Filing Cost (Govt): AED ______</li>
                <li>Time Frame for Initial Approval/Other Decisions: Approximately 5–6 months</li>
                <li>Power of attorney drafting & translation fees: AED ______</li>
                <li>Professional Fees: AED ______</li>
                <li>Official Gazette Publication Time Frame: Approximately 1–2 months</li>
            </ul>
            
            <h3>STAGE 3 – Registration</h3>
            <ul>
                <li>If no objections are raised within 30 days following the publication in the Official Gazette, the trademark will proceed to registration.</li>
                <li>At this stage, a final payment of AED ______ is required to the government to receive the registration certificate. This payment must be made within 30 days from the end of the publication period. (If there are any holidays, we need to pay before that)</li>
            </ul>
            
            <div class="warning">
                <h3>NOTES</h3>
                <ul>
                    <li>All fees are required to be paid in advance at each stage and are non-refundable.</li>
                    <li>A 5% VAT is applicable to our professional fees.</li>
                    <li>The fees outlined above do not include disbursements and expenses, such as courier services, local legalization, and bank charges.</li>
                    <li>If original invoices are mandatory or payment is made by cheque, courier services will be arranged at actual charges.</li>
                </ul>
            </div>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">06</div>
    </div>

    <!-- Page 7 -->
    <div class="page-container">
        <div class="header">
            <h2>PROTECTION PERIOD FOR UAE</h2>
        </div>
        
        <div class="section">
            <p>The certificates are valid for 10 years and can be renewed for the same period.</p>
            
            <div class="warning">
                <p><strong>Disclaimer.</strong> A trademark registration is valid for 10 years from the date of filing the application and it is renewable for similar periods. Please be informed that the proposed quote include "Professional and Governmental charges. UAE adopts a single filing system; therefore, a separate application should be filed with respect to each trademark and each class of goods / services. The time span for completing the registration formalities ranges from 05 to 06 months in the normal course of events. Naturally, in the case of any technical inspection requirement by the Trademark Office or any opposition against the trademark, the procedure would be longer. All costs quoted in this proposal are non-refundable under any circumstances from the confirmation of the same. These charges apply only if the application proceeds normally to registration without significant objections from authorities or opposition from third parties. The estimated time frames and document requirements are based on our experience with similar services. They may vary according to the Ministry’s schedule and updated requirements. Please be aware that the acceptance, refusal, or objection of the trademark application depends on the Examiner’s assessment at the Ministry. The Examiner holds full discretion to reject or issue office actions for descriptive, generic, geographic, or otherwise unregistrable trademarks in accordance with Federal Decree Law No. 36 of 2021 regarding trademarks. We Alaque trademark services cannot be held responsible for the Examiner’s decision, as they are the final authority on such matters. Our quoted prices do not include VAT or any other government-imposed levies or taxes. These will be charged as applicable at the time of billing, regardless of when the purchase order was placed. There will only be an additional cost if there are any hindrances occurred not only limited in the procedure like opposition, And grievances, Or make an amendment at the request of the examination department responding to official action, attestation, and translation. We will first advise you if there is any; together with an estimate of the additional costs before we proceed.</p>
            </div>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">07</div>
    </div>

    <!-- Page 8 -->
    <div class="page-container">
        <div class="header">
            <h2>ABOUT US</h2>
        </div>
        
        <div class="section">
            <h3>WE STAND FOR</h3>
            
            <h3>OUR MISSION</h3>
            <p>To provide the highest level of efficient, quality and personalized professional service on a proactive basis. To provide qualitative solutions that assists our clients at every stage of development to achieve their business targets</p>
            
            <h3>OUR VISION</h3>
            <p>To remain as the top recognized firms in UAE within the corporate world, providing business solutions based on extensive research, with special emphasis on the convenience and absolute satisfaction of our clients</p>
            
            <h3>OUR VALUES</h3>
            <p><strong>Sensitivity</strong> – To keep our clients and ourselves up-to-date and sensitive to the business environment. <strong>Total Commitment and Excellence</strong> – to be up-to-date on expertise and the highest technical standards.</p>
            
            <h3>SPECIALITY PRACTICES</h3>
            <ul>
                <li><strong>TRADEMARK</strong> - Trademark registration services in United Arab Emirates and other countries across the globe</li>
                <li><strong>COPYRIGHT & PATENT</strong> - Copyright registration services in UAE, GCC and other countries</li>
                <li><strong>BUSINESS ATTESTATION SERVICES</strong> - All kinds of Business documentation services</li>
                <li><strong>BUSINESS SERVICES</strong> - Business Transaction Support, Business Setup and Company Formation Services, Mainland (LLC) All Major Free Zones in the UAE</li>
            </ul>
            
            <h3>OUR FOCUS</h3>
            <ul>
                <li>Up-to-Date with markets changes and amendments in guidelines</li>
                <li>AIEQUE provides a single point-of-contact for registration across the globe</li>
            </ul>
            
            <h3>OUR REACH</h3>
            <ul>
                <li>We provide services across the globe</li>
                <li>Consistency in the services delivered</li>
                <li>Experts in the field who closely monitor and evaluate each client enquiries and requirements</li>
            </ul>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">08</div>
    </div>

    <!-- Page 9 -->
    <div class="page-container">
        <div class="header">
            <h2>CONTACT INFORMATION</h2>
        </div>
        
        <div class="section">
            <h3>For more information, connect</h3>
            
            <div class="info-grid" style="grid-template-columns: 1fr;">
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Designation:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Mobile:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Telephone:</span>
                    <span>________________</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Fax:</span>
                    <span>________________</span>
                </div>
            </div>
        </div>
        
        <div class="footer">
            © 2021 AIEQUE Trademark Services | www.aieque.com
        </div>
        
        <div class="page-number">09</div>
    </div>

    <!-- Print button for convenience -->
    <div style="position: fixed; bottom: 20px; right: 20px; z-index: 1000;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print/Save as PDF
        </button>
    </div>

    <script>
        // Add page numbering dynamically
        document.addEventListener('DOMContentLoaded', function() {
            const pages = document.querySelectorAll('.page-container');
            pages.forEach((page, index) => {
                const pageNumber = page.querySelector('.page-number');
                if (pageNumber) {
                    // Format page number with leading zero for single digits
                    pageNumber.textContent = (index + 1).toString().padStart(2, '0');
                }
            });
        });
    </script>
</body>
</html>