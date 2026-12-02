# NewBoss Windows inventory

Read-only inspection of D:\NewBoss.Win\newboss.exe and the Data folder. File references come from the compiled executable. A form or report reference does not establish that it is available to every user or company. The inventory includes file names and database field definitions only.

## Database files

The installation uses local Visual FoxPro DBF tables, with CDX indexes and FPT memo files. No Visual FoxPro DBC database container was found in the inspected Data tree. SQL and ODBC strings occur in the executable. An active external database connection was not verified.

| Extension | Files |
|---|---:|
| .DBF | 25,519 |
| .CDX | 23,501 |
| .FPT | 1,587 |
| .SHS | 14 |
| .BAK | 8 |
| .XLS | 1 |

Counts include repeated table names across folders. Monthly payroll tables also recur with names such as pt102026.dbf.

## Table names

Named tables are grouped by basename. Generated-looking names starting with an underscore and names containing four consecutive digits are excluded from this table.

| Table | File copies |
|---|---:|
| advtrans.dbf | 197 |
| appendixa.dbf | 49 |
| attmast.dbf | 197 |
| bankbranch.dbf | 197 |
| bankmast.dbf | 197 |
| categorymast.dbf | 349 |
| compmast.dbf | 4 |
| comprights.dbf | 1 |
| daysmast.dbf | 197 |
| dedmast.dbf | 197 |
| depndmast.dbf | 349 |
| desgmast.dbf | 293 |
| earnmast.dbf | 197 |
| empmast.dbf | 350 |
| esichlngrp.dbf | 350 |
| esicpaid.dbf | 350 |
| familymast.dbf | 350 |
| form2mast.dbf | 34 |
| grademast.dbf | 198 |
| leavemast.dbf | 198 |
| loantrans.dbf | 198 |
| location.dbf | 350 |
| looffice.dbf | 350 |
| mistrans.dbf | 28 |
| mlwfchlngrp.dbf | 350 |
| mlwfslab.dbf | 4 |
| nationmast.dbf | 4 |
| paymast.dbf | 36 |
| paymode.dbf | 198 |
| paytrn.dbf | 3 |
| penbankmast.dbf | 350 |
| pennominee.dbf | 350 |
| pensnomimast.dbf | 345 |
| pfchlngrp.dbf | 345 |
| pfdues.dbf | 345 |
| pfnomimast.dbf | 345 |
| pfnominee.dbf | 345 |
| pfpaid.dbf | 345 |
| prevempmast.dbf | 345 |
| prinemp.dbf | 345 |
| proftaxchlngrp.dbf | 345 |
| shiftmast.dbf | 188 |
| skiptabs.dbf | 4 |
| slabmast.dbf | 4 |
| statemast.dbf | 4 |
| supmast.dbf | 188 |
| unionmast.dbf | 188 |
| user_mast.dbf | 4 |
| user_rights.dbf | 3 |
| withtrans.dbf | 61 |

## Sample table schemas

Each schema comes from the header of the most recently modified file with that name. Other copies may have different columns.

### compmast.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| CODE | C | 8 | 0 |
| NAME | C | 50 | 0 |
| ADD1 | C | 50 | 0 |
| ADD2 | C | 50 | 0 |
| ADD3 | C | 50 | 0 |
| CITY | C | 15 | 0 |
| ZIP | C | 7 | 0 |
| NAME1 | C | 50 | 0 |
| ESICCOVER | I | 4 | 0 |
| ESI_EE | N | 5 | 2 |
| ESI_ER | N | 5 | 2 |
| PFCOVER | I | 4 | 0 |
| PFCODE | C | 15 | 0 |
| PFRATE | N | 5 | 2 |
| PFCOVDT | D | 8 | 0 |
| PENCOVDT | D | 8 | 0 |
| EDLICOVDT | D | 8 | 0 |
| PF_OFFICE | C | 10 | 0 |
| ACC_GROUP | C | 7 | 0 |
| PTAXCOVER | I | 4 | 0 |
| PTAXCOVDT | D | 8 | 0 |
| PTAXCODE | C | 20 | 0 |
| LWFCOVER | I | 4 | 0 |
| LWFCODE | C | 20 | 0 |
| LWFCOVDT | D | 8 | 0 |
| AUTONAME | C | 50 | 0 |
| DESIGN | C | 50 | 0 |
| PFEXEMPTED | I | 4 | 0 |
| TRUSTNAME | C | 50 | 0 |
| INDTYPE | C | 50 | 0 |
| EXMSECTION | C | 40 | 0 |
| EXM_DATE | D | 8 | 0 |
| EXM_AUTHOR | C | 50 | 0 |
| TRUST_DATE | D | 8 | 0 |
| TERM | C | 50 | 0 |
| OWNER_NAME | C | 50 | 0 |
| OWNER_ADD1 | C | 50 | 0 |
| OWNER_ADD2 | C | 50 | 0 |
| OWNER_ADD3 | C | 50 | 0 |
| OWNER_ADD4 | C | 50 | 0 |
| EDLIEXMSEC | C | 10 | 0 |
| EDLIMP | C | 13 | 0 |
| EDLIEXEMPT | I | 4 | 0 |
| PREMIUMPD | N | 10 | 2 |
| PREM_DOP | D | 8 | 0 |
| PREM_YEAR | C | 9 | 0 |
| INSP_CHRG | N | 10 | 3 |
| SALTITLE | C | 80 | 0 |
| SAL_TYPE | I | 4 | 0 |
| USERID | C | 10 | 0 |
| UPDATEDON | T | 8 | 0 |
| PF_STATE | C | 2 | 0 |
| PF_OFF | C | 3 | 0 |
| PF_CODE | C | 7 | 0 |
| PF_EXT | C | 3 | 0 |
| NEWCOL4 | N | 7 | 2 |
| NEWCOL5 | C | 15 | 0 |
| START_DT | D | 8 | 0 |
| ACC_PERIOD | I | 4 | 0 |
| LEAVEMONTH | N | 2 | 0 |
| EMAILID | C | 254 | 0 |
| WEBSITE | C | 100 | 0 |
| GSTNO | C | 20 | 0 |
| LIN | C | 13 | 0 |
| WO_NO | C | 20 | 0 |

### empmast.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| EMPLOYEEID | N | 10 | 0 |
| U_ID | C | 16 | 0 |
| EMP_NAME | C | 40 | 0 |
| SSN_NO | C | 20 | 0 |
| PF_NO | N | 10 | 0 |
| PEN_NO | N | 10 | 0 |
| EDLI_NO | N | 10 | 0 |
| DESG_CD | C | 10 | 0 |
| PAY_TYPE | I | 4 | 0 |
| MID_NAME | C | 40 | 0 |
| MOTHERNME | C | 40 | 0 |
| MARSTATUS | I | 4 | 0 |
| OTHERNAME | C | 40 | 0 |
| GENDER | I | 4 | 0 |
| DOB | D | 8 | 0 |
| DOJ | D | 8 | 0 |
| DOD | D | 8 | 0 |
| BIRTH_PLAC | C | 20 | 0 |
| DOL | D | 8 | 0 |
| REAS_LEAV | C | 20 | 0 |
| NATION | C | 5 | 0 |
| WORKNATION | C | 5 | 0 |
| HEIGHT | N | 6 | 2 |
| IDMARKS | C | 20 | 0 |
| PEN_BNK_ID | C | 5 | 0 |
| PASSPORTNO | C | 20 | 0 |
| DRV_LIC_NO | C | 20 | 0 |
| QUALIF | M | 4 | 0 |
| CAST_ID | C | 5 | 0 |
| PERM_ADD1 | C | 50 | 0 |
| PERM_ADD2 | C | 50 | 0 |
| PERM_ADD3 | C | 50 | 0 |
| CORR_ADD1 | C | 50 | 0 |
| CORR_ADD2 | C | 50 | 0 |
| CORR_ADD3 | C | 50 | 0 |
| PR_EMP_ID | I | 4 | 0 |
| CURR_SERVD | C | 25 | 0 |
| PF_MEM | I | 4 | 0 |
| VOL_PF | I | 4 | 0 |
| VOL_PF_TY | I | 4 | 0 |
| VOL_PF_RT | N | 10 | 2 |
| PEN_MEM | I | 4 | 0 |
| VOL_PEN | I | 4 | 0 |
| VOL_PEN_TY | I | 4 | 0 |
| VOL_PEN_RT | N | 10 | 2 |
| ESIC_MEM | I | 4 | 0 |
| PTAX_MEM | I | 4 | 0 |
| LWF_MEM | I | 4 | 0 |
| DOJ_PF | D | 8 | 0 |
| DOJ_PEN | D | 8 | 0 |
| ESIC_NO | C | 17 | 0 |
| DOL_PF | D | 8 | 0 |
| DOL_PEN | D | 8 | 0 |
| REASON_PF | C | 20 | 0 |
| REASON_PEN | C | 20 | 0 |
| DOCNO_NAME | C | 25 | 0 |
| LOC_CD | I | 4 | 0 |
| SHIFT_CD | I | 4 | 0 |
| IN_TIME | N | 5 | 2 |
| OUT_TIME | N | 5 | 2 |
| BANK_CD | I | 4 | 0 |
| SAL_AC_NO | C | 25 | 0 |
| PAY_MODE | I | 4 | 0 |
| EMAIL_ID | C | 50 | 0 |
| USERID | C | 10 | 0 |
| UPDATEDON | T | 8 | 0 |
| PRINEMP | I | 4 | 0 |
| TEL_NO | C | 10 | 0 |
| GRADE_CODE | I | 4 | 0 |
| WEEKOFF1 | I | 4 | 0 |
| WEEKOFF2 | I | 4 | 0 |
| WEEKOFF3 | I | 4 | 0 |
| WEEKOFF4 | I | 4 | 0 |
| WEEKOFF5 | I | 4 | 0 |
| WEEKOFF6 | I | 4 | 0 |
| WEEKOFF7 | I | 4 | 0 |
| HALF11 | I | 4 | 0 |
| HALF12 | I | 4 | 0 |
| HALF21 | I | 4 | 0 |
| HALF22 | I | 4 | 0 |
| HALF31 | I | 4 | 0 |
| HALF32 | I | 4 | 0 |
| HALF41 | I | 4 | 0 |
| HALF42 | I | 4 | 0 |
| HALF51 | I | 4 | 0 |
| HALF52 | I | 4 | 0 |
| HALF61 | I | 4 | 0 |
| HALF62 | I | 4 | 0 |
| HALF71 | I | 4 | 0 |
| HALF72 | I | 4 | 0 |
| UNIONCODE | I | 4 | 0 |
| AGE | N | 3 | 0 |
| AGE_YR | N | 4 | 0 |
| DISABLED | L | 1 | 0 |
| IFSC_CODE | C | 20 | 0 |
| OT_APPL | I | 4 | 0 |
| OT_CALC | I | 4 | 0 |
| OT_RATE | N | 10 | 2 |
| OT_FACTOR | N | 7 | 2 |
| PHOTO_FILE | C | 75 | 0 |
| ERPFLIMIT | I | 4 | 0 |
| EEPFLIMIT | I | 4 | 0 |
| EEPFWAGES | N | 10 | 2 |
| ERPFWAGES | N | 10 | 2 |
| PRESICNO | N | 15 | 0 |
| PRERESICCD | C | 30 | 0 |
| PREMPNAME | C | 40 | 0 |
| PREMPADD1 | C | 40 | 0 |
| PREMPADD2 | C | 40 | 0 |
| PREMPADD3 | C | 40 | 0 |
| STATUS | C | 1 | 0 |
| EXEMPTED | C | 1 | 0 |
| REM_MODE | I | 4 | 0 |
| REM_IFSC | C | 20 | 0 |
| REM_SBACNO | C | 20 | 0 |
| REM_BANK | C | 50 | 0 |
| REM_BNK_BR | C | 25 | 0 |
| REM_BNKAD1 | C | 50 | 0 |
| REM_BNKAD2 | C | 50 | 0 |
| REM_BNKAD3 | C | 50 | 0 |
| REMHISTORY | M | 4 | 0 |
| REM_DATE | D | 8 | 0 |
| REM_SUBDT | D | 8 | 0 |
| SCHEME_CER | L | 1 | 0 |
| CLAIMENT | C | 40 | 0 |
| EMP_JOB | C | 25 | 0 |
| BON_APPL | I | 4 | 0 |
| ACC_PERIOD | I | 4 | 0 |
| PREVPFNO | C | 22 | 0 |
| PREVPENNO | C | 22 | 0 |
| PREVDOJPF | D | 8 | 0 |
| PREVDOLPF | D | 8 | 0 |
| PRVPFTRUST | N | 1 | 0 |
| EID | C | 16 | 0 |
| COC | N | 1 | 0 |
| UAN | N | 12 | 0 |
| KYC_DOC | C | 1 | 0 |
| KYC_BK_NO | C | 30 | 0 |
| KYC_BK_NM | C | 85 | 0 |
| AADHAAR_ID | C | 12 | 0 |
| AADHAAR_NM | C | 85 | 0 |
| PAN_NO | C | 10 | 0 |
| PAN_NM | C | 85 | 0 |
| KYC_DOC_NO | C | 30 | 0 |
| KYC_IFSC | C | 11 | 0 |
| KYC_NAME | C | 85 | 0 |
| KYC_EXP_DT | D | 8 | 0 |
| KYC_EDU | C | 1 | 0 |
| HNDCAP | C | 1 | 0 |
| HND_TYPE | C | 1 | 0 |
| BANKKYC | N | 1 | 0 |
| AADHAARKYC | N | 1 | 0 |
| PANKYC | N | 1 | 0 |
| HOLDPENMEM | N | 1 | 0 |
| PAN_WARD | C | 15 | 0 |
| PAN_AR_CD | C | 5 | 0 |
| PAN_AO_TY | C | 5 | 0 |
| PAN_RNG_CD | C | 5 | 0 |
| PAN_AO_NO | C | 5 | 0 |
| SCN | C | 15 | 0 |
| PPO | C | 15 | 0 |
| PP_VLD_DT | D | 8 | 0 |
| JOIN_WGS | N | 12 | 2 |
| PREVDOJPN | D | 8 | 0 |
| PREVDOLPN | D | 8 | 0 |
| PREV_NCP | I | 4 | 0 |
| DIFF_PEN | N | 1 | 0 |
| DIFFPENPN | N | 1 | 0 |
| PP_CU_ISS | C | 5 | 0 |
| PP_ISS_DT | D | 8 | 0 |
| VIS_ISS_AT | C | 5 | 0 |
| VIS_FRO_DT | D | 8 | 0 |
| VIS_UP2_DT | D | 8 | 0 |
| COC_ISS_AT | C | 5 | 0 |
| COC_FRO_DT | D | 8 | 0 |
| COC_UP2_DT | D | 8 | 0 |
| COC_ISS_DT | D | 8 | 0 |
| EMP_CITY | C | 50 | 0 |
| LIN_NO | N | 12 | 0 |

### attmast.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| EMPLOYEEID | N | 10 | 0 |
| U_ID | C | 16 | 0 |
| DESG_CD | C | 10 | 0 |
| YEAR | I | 4 | 0 |
| MONTH | I | 4 | 0 |
| SAL_YEAR | I | 4 | 0 |
| SAL_MONTH | I | 4 | 0 |
| LOC_CD | I | 4 | 0 |
| SHIFT_CD | I | 4 | 0 |
| PAY_DT | D | 8 | 0 |
| DP | N | 7 | 2 |
| AB | N | 7 | 2 |
| PF_WAGES | N | 10 | 2 |
| PEN_WAGES | N | 10 | 2 |
| EDLI_WAGES | N | 10 | 2 |
| EE_PF | N | 10 | 2 |
| EE_VPF | N | 10 | 2 |
| EE_FPF | N | 10 | 2 |
| ER_PF | N | 10 | 2 |
| ER_FPF | N | 10 | 2 |
| ESIC_WAGES | N | 10 | 2 |
| ESIC_DAYS | N | 7 | 2 |
| EE_ESIC | N | 10 | 2 |
| ER_ESIC | N | 10 | 2 |
| PTAX_WAGES | N | 10 | 2 |
| PTAX | N | 10 | 2 |
| LWF_WAGES | N | 10 | 2 |
| EE_LWF | N | 10 | 2 |
| ER_LWF | N | 10 | 2 |
| REF_NO | C | 20 | 0 |
| REMARK | C | 50 | 0 |
| STATUS | C | 1 | 0 |
| EXEMPTED | C | 1 | 0 |
| UPDATEDON | T | 8 | 0 |
| USERID | C | 10 | 0 |
| PF_MEM | I | 4 | 0 |
| VOL_PF | I | 4 | 0 |
| VOL_PF_TY | I | 4 | 0 |
| VOL_PF_RT | N | 10 | 2 |
| PEN_MEM | I | 4 | 0 |
| VOL_PEN | I | 4 | 0 |
| VOL_PEN_TY | I | 4 | 0 |
| VOL_PEN_RT | N | 10 | 2 |
| ESIC_MEM | I | 4 | 0 |
| PTAX_MEM | I | 4 | 0 |
| LWF_MEM | I | 4 | 0 |
| PF_GR_CD | I | 4 | 0 |
| ESIC_GR_CD | I | 4 | 0 |
| PTAX_GR_CD | I | 4 | 0 |
| MLWF_GR_CD | I | 4 | 0 |
| LOCALOFFCD | I | 4 | 0 |
| SAL_SC_NO | C | 25 | 0 |
| BANK_BR_CD | I | 4 | 0 |
| BANK_CD | I | 4 | 0 |
| CON_REF_NO | C | 30 | 0 |
| SUP_CD | I | 4 | 0 |
| _ARREARS | N | 1 | 0 |
| NATION | C | 5 | 0 |
| WORKNATION | C | 5 | 0 |
| COC | N | 1 | 0 |
| GR_WAGES | N | 10 | 2 |

### leavemast.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| EMPLOYEEID | N | 10 | 0 |
| U_ID | C | 16 | 0 |
| CL | N | 7 | 2 |
| OPN_CL | N | 7 | 2 |
| PL | N | 7 | 2 |
| OPN_PL | N | 7 | 2 |
| SL | N | 7 | 2 |
| OPN_SL | N | 7 | 2 |
| UPDATEDON | T | 8 | 0 |
| USERID | C | 10 | 0 |

### paymast.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| EMPLOYEEID | N | 10 | 0 |
| U_ID | C | 16 | 0 |
| BASIC | N | 10 | 2 |
| DA | N | 10 | 2 |
| HRA | N | 10 | 2 |
| CON | N | 10 | 2 |
| OT | N | 10 | 2 |
| ADVANCE | N | 10 | 2 |
| LOAN | N | 10 | 2 |
| UPDATEDON | T | 8 | 0 |
| USERID | C | 10 | 0 |

### pt102026.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| EMPLOYEEID | N | 10 | 0 |
| U_ID | C | 16 | 0 |
| DESG_CD | C | 10 | 0 |
| YEAR | I | 4 | 0 |
| MONTH | I | 4 | 0 |
| SAL_YEAR | I | 4 | 0 |
| SAL_MONTH | I | 4 | 0 |
| LOC_CD | I | 4 | 0 |
| SHIFT_CD | I | 4 | 0 |
| PAY_DT | D | 8 | 0 |
| DP | N | 7 | 2 |
| AB | N | 7 | 2 |
| PF_WAGES | N | 10 | 2 |
| PEN_WAGES | N | 10 | 2 |
| EDLI_WAGES | N | 10 | 2 |
| EE_PF | N | 10 | 2 |
| EE_VPF | N | 10 | 2 |
| EE_FPF | N | 10 | 2 |
| ER_PF | N | 10 | 2 |
| ER_FPF | N | 10 | 2 |
| ESIC_WAGES | N | 10 | 2 |
| ESIC_DAYS | N | 7 | 2 |
| EE_ESIC | N | 10 | 2 |
| ER_ESIC | N | 10 | 2 |
| PTAX_WAGES | N | 10 | 2 |
| PTAX | N | 10 | 2 |
| LWF_WAGES | N | 10 | 2 |
| EE_LWF | N | 10 | 2 |
| ER_LWF | N | 10 | 2 |
| REF_NO | C | 20 | 0 |
| REMARK | C | 50 | 0 |
| STATUS | C | 1 | 0 |
| EXEMPTED | C | 1 | 0 |
| UPDATEDON | T | 8 | 0 |
| USERID | C | 10 | 0 |
| PF_MEM | I | 4 | 0 |
| VOL_PF | I | 4 | 0 |
| VOL_PF_TY | I | 4 | 0 |
| VOL_PF_RT | N | 10 | 2 |
| PEN_MEM | I | 4 | 0 |
| VOL_PEN | I | 4 | 0 |
| VOL_PEN_TY | I | 4 | 0 |
| VOL_PEN_RT | N | 10 | 2 |
| ESIC_MEM | I | 4 | 0 |
| PTAX_MEM | I | 4 | 0 |
| LWF_MEM | I | 4 | 0 |
| PF_GR_CD | I | 4 | 0 |
| ESIC_GR_CD | I | 4 | 0 |
| PTAX_GR_CD | I | 4 | 0 |
| MLWF_GR_CD | I | 4 | 0 |
| LOCALOFFCD | I | 4 | 0 |
| SAL_SC_NO | C | 25 | 0 |
| BANK_BR_CD | I | 4 | 0 |
| BANK_CD | I | 4 | 0 |
| CON_REF_NO | C | 30 | 0 |
| SUP_CD | I | 4 | 0 |
| _ARREARS | N | 1 | 0 |
| NATION | C | 5 | 0 |
| WORKNATION | C | 5 | 0 |
| COC | N | 1 | 0 |
| GR_WAGES | N | 10 | 2 |

### loantrans.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| U_ID | C | 16 | 0 |
| MONTH | I | 4 | 0 |
| YEAR | I | 4 | 0 |
| LOAN_DT | D | 8 | 0 |
| AMOUNT | N | 10 | 2 |
| EMI | I | 4 | 0 |
| REMARKS | C | 40 | 0 |
| USERID | C | 10 | 0 |
| UPDATEDON | T | 8 | 0 |

### pfdues.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| YEAR | I | 4 | 0 |
| MONTH | I | 4 | 0 |
| PF_GR_CD | I | 4 | 0 |
| PFWAGES | N | 12 | 2 |
| AC_I_EE | N | 12 | 2 |
| AC_I_ER | N | 12 | 2 |
| AC_II | N | 12 | 2 |
| FPFWAGES | N | 12 | 2 |
| AC_X_EE | N | 12 | 2 |
| AC_X_ER | N | 12 | 2 |
| EDLIWAGES | N | 12 | 2 |
| AC_XXI | N | 12 | 2 |
| AC_XXII | N | 12 | 2 |
| REG_EPF | N | 5 | 0 |
| CON_EPF | N | 5 | 0 |
| REG_FPF | N | 5 | 0 |
| CON_FPF | N | 5 | 0 |
| EXM_EMP | N | 5 | 0 |
| UNEXM_EMP | N | 5 | 0 |
| UNEXM_PS_W | N | 12 | 2 |
| VOL_MEM | N | 5 | 0 |
| INSP_PSTDU | N | 12 | 2 |
| INSP_CHRG | N | 12 | 2 |
| INSP_CHRGP | N | 12 | 2 |
| INSP_CHRGD | D | 8 | 0 |
| INS_XXII | N | 12 | 2 |
| PENAL | N | 12 | 2 |
| PENAL_I | N | 12 | 2 |
| PENAL_II | N | 12 | 2 |
| PENAL_X | N | 12 | 2 |
| PENAL_XXI | N | 12 | 2 |
| PENAL_XXII | N | 12 | 2 |
| MISC_II | N | 12 | 2 |
| MISC_XXII | N | 12 | 2 |
| EXCLU_MEM | N | 5 | 0 |
| EXCLU_MEMC | N | 5 | 0 |
| AWPEPFMEM | N | 5 | 0 |
| AWPFPFMEM | N | 5 | 0 |
| F5EPFMEM | N | 5 | 0 |
| F5FPFMEM | N | 5 | 0 |
| F10EPFMEM | N | 5 | 0 |
| F10FPFMEM | N | 5 | 0 |
| LEFTEPFMEM | N | 5 | 0 |
| LEFTEPSMEM | N | 5 | 0 |
| REFUND | N | 10 | 2 |
| CONT_EMPL | N | 4 | 0 |
| EXCL_NO | I | 4 | 0 |
| EXCL_WAGES | N | 12 | 2 |
| GR_WAGES | N | 12 | 2 |
| NCP_DAYS | N | 10 | 2 |
| UPDATEDON | T | 8 | 0 |
| USERID | C | 10 | 0 |

### esicpaid.dbf

DBF header version 0x30.

| Field | DBF type | Width (bytes) | Decimal places |
|---|---|---:|---:|
| MONTH | I | 4 | 0 |
| YEAR | I | 4 | 0 |
| ESIC_GR_CD | I | 4 | 0 |
| ESIC_WAGES | N | 12 | 2 |
| EE_CONT | N | 12 | 2 |
| ER_CONT | N | 12 | 2 |
| EE_PAID | N | 12 | 2 |
| ER_PAID | N | 12 | 2 |
| BANK | C | 40 | 0 |
| DATE | D | 8 | 0 |
| REGULAR | N | 5 | 0 |
| CONTRACT | N | 5 | 0 |
| PART | N | 1 | 0 |
| FLAG | C | 1 | 0 |
| EXCL_EMP | N | 6 | 0 |
| EXCL_WAGES | N | 12 | 2 |
| CHQ_NO | C | 10 | 0 |
| CHQ_DT | D | 8 | 0 |
| DEPOSITBNK | C | 20 | 0 |
| MODE | C | 10 | 0 |
| DFSUB | N | 10 | 0 |
| TICSRCD | N | 10 | 0 |
| PICSRCD | N | 10 | 0 |
| PICSDIST | N | 10 | 0 |
| ACCIDENTS | N | 10 | 0 |
| NEWCOVEMP | N | 10 | 0 |
| NCEWAGES | N | 12 | 2 |
| NUNCEMP | N | 10 | 0 |
| NUNCEWAGES | N | 12 | 2 |
| CCEMP | N | 10 | 0 |
| CCEWAGES | N | 12 | 2 |
| CUNCEMP | N | 10 | 0 |
| CHAL_NO | C | 20 | 0 |
| CUNCEWAGES | N | 12 | 2 |
| USERID | C | 10 | 0 |
| UPDATEDON | T | 8 | 0 |

## References in the executable

### .dbf (20)

- attmast.dbf
- billlog.dbf
- billsetup.dbf
- desgmast.dbf
- donglemast.dbf
- empmast.dbf
- grademast.dbf
- indexmast.dbf
- leavemast.dbf
- location.dbf
- nationmast.dbf
- para.dbf
- paymast.dbf
- paytrn.dbf
- pfoffice.dbf
- querytbl.dbf
- reserve.dbf
- strumemo.dbf
- user_mast.dbf
- user_rights.dbf

### .frx (59)

- appendixa.frx
- banktransferstatement.frx
- banktransferstatementneft.frx
- bonusregisger.frx
- compositclaimform_aadhar.frx
- compositclaimform_nonaadhar.frx
- compositdeathclaim.frx
- esichallan.frx
- esiclisting.frx
- exmrecostat.frx
- form10.frx
- form10c.frx
- form11.frx
- form12a.frx
- form13.frx
- form15g.frx
- form19.frx
- form1if.frx
- form2.frx
- form23.frx
- form24.frx
- form2if.frx
- form32.frx
- form32summary.frx
- form37.frx
- form3a.frx
- form3aoldformat.frx
- form3if.frx
- form3ps.frx
- form4if.frx
- form4ps.frx
- form5.frx
- form5ps.frx
- form6a.frx
- form6aoldformat.frx
- form6ps.frx
- form7.frx
- form7oldformat.frx
- form8.frx
- form8oldformat.frx
- form9.frx
- interestsheet.frx
- leaveregister.frx
- lwfchallan.frx
- masterlisting.frx
- musterroll.frx
- payslip.frx
- pensionregister.frx
- pfchallan.frx
- pfduespaidstatement.frx
- pflisting.frx
- pflisting1.frx
- pfregister.frx
- pfwithdrawalregister.frx
- printrcc.frx
- ptaxchallan.frx
- ptaxlwfsummary.frx
- salregister.frx
- wrapping.frx

### .fxp (4)

- checkinst.fxp
- commonprogs.fxp
- newboss.fxp
- sp.fxp

### .mpr (1)

- smainmenu.mpr

### .mpx (1)

- smainmenu.mpx

### .prg (4)

- checkinst.prg
- commonprogs.prg
- newboss.prg
- sp.prg

### .scx (122)

- frmadvanceentry.scx
- frmannexure2.scx
- frmbankmast.scx
- frmbanktransferstatement.scx
- frmbonuscalc.scx
- frmchangepassword.scx
- frmclaimsettlementmis.scx
- frmcommonmast.scx
- frmcommonmasterprint.scx
- frmcompdcaseforms.scx
- frmcomphelp.scx
- frmcompmast.scx
- frmcostcentrewisesummary.scx
- frmcreatetables.scx
- frmdataimport.scx
- frmdaysmast.scx
- frmdedumast.scx
- frmearnmast.scx
- frmecrfile.scx
- frmecrfile_vii.scx
- frmecstatement.scx
- frmeditsalary.scx
- frmemployeebrow.scx
- frmemployeemast.scx
- frmesicaadhaarupload.scx
- frmesicchallanentry.scx
- frmesicchallanprint.scx
- frmesicrccprint.scx
- frmesicreportsprint.scx
- frmexport3adata.scx
- frmexportclaimsettlement.scx
- frmexportempmast.scx
- frmexportesicdata.scx
- frmexportform10.scx
- frmexportform5memberdata.scx
- frmfamilydetails.scx
- frmform11.scx
- frmform12aprint.scx
- frmform13.scx
- frmform23.scx
- frmform24.scx
- frmform24process.scx
- frmform37.scx
- frmform3aprint.scx
- frmform5print.scx
- frmform6aprint.scx
- frmform7print.scx
- frmform8print.scx
- frmform9print.scx
- frmgetappendixadetails.scx
- frmgetcharges.scx
- frmgetcomp.scx
- frmgetdays.scx
- frmgetdependentfamilydetails.scx
- frmgetesicreasoncodes.scx
- frmgetfamilydetails.scx
- frmgetfieldsforimoprt.scx
- frmgetform2details.scx
- frmgetformula.scx
- frmgetkycdetails.scx
- frmgetloaninfo.scx
- frmgetpaytrndata.scx
- frmgetpennomineedetails.scx
- frmgetpfnomineedetails.scx
- frmgettransquery.scx
- frmgetyear.scx
- frmgrademast.scx
- frmimportdirectsalary.scx
- frmindexfiles.scx
- frmindexfilesbills.scx
- frminstalltables.scx
- frmintsheet.scx
- frmiwreturn_v1.scx
- frmkycbrowse.scx
- frmkyclogentry.scx
- frmlabregistration.scx
- frmleavemastentry.scx
- frmleaveregister.scx
- frmloanentry.scx
- frmlocationmast.scx
- frmlocationwisecompsumm.scx
- frmloesicmast.scx
- frmmainform.scx
- frmmlwfslabmast.scx
- frmmustermaint.scx
- frmmusterprint.scx
- frmobbalentry.scx
- frmobimport.scx
- frmpensionreco.scx
- frmpfchallanentry.scx
- frmpfesicdataentry.scx
- frmpfesicmonthlyregister.scx
- frmpfexemptedchallan.scx
- frmpfreco.scx
- frmpfregfebending.scx
- frmpftrackerentry.scx
- frmprintappendixa.scx
- frmprintpayslip.scx
- frmprintreport.scx
- frmproftaxsumm.scx
- frmptaxslabmast.scx
- frmqueryreport.scx
- frmrateexportimport.scx
- frmretirementbenifits.scx
- frmsalaryreg.scx
- frmsalarysum.scx
- frmselectrecs.scx
- frmshowemphelp.scx
- frmshowinfo.scx
- frmshowsalarydetails.scx
- frmshowwarning.scx
- frmsuvidhaportal.scx
- frmtransferinentry.scx
- frmuanactivationdata.scx
- frmuanregbulkupload.scx
- frmuantextfile.scx
- frmuploadtrustcontri.scx
- frmusermast.scx
- frmuserrights.scx
- frmwithdrawalregister.scx
- frmyearend.scx
- frmyearlypfentry.scx

### .vcx (8)

- _framewk.vcx
- _reports.vcx
- gridtyle.vcx
- mylib.vcx
- wizbase.vcx
- wizbtns.vcx
- wizembss.vcx
- wizstyle.vcx
