// const ZKLib = require("node-zklib");
// const mysql = require("mysql2");
// const mysqlPromise = require("mysql2/promise");
// const util = require("util");

// const zkInstance = new ZKLib("192.168.0.150", 4370, 10000, 4000);

// // MySQL Config
// const dbConfig = {
//     host: "localhost",
//     user: "root",
//     password: "root",
//     database: "gighz"
// };

// // Sync biometric users and logs
// (async () => {
//     const db = mysql.createConnection(dbConfig);
//     const query = util.promisify(db.query).bind(db);

//     db.connect(err => {
//         if (err) {
//             console.error("❌ MySQL Connection Failed:", err);
//             process.exit(1);
//         }
//         console.log("✅ Connected to MySQL!");
//     });

//     try {
//         await zkInstance.createSocket();
//         console.log("✅ Connected to eSSL Biometric Device!");

//         // Fetch biometric users
//         let users = await zkInstance.getUsers();
//         if (!Array.isArray(users)) users = [users];
//         users = users[0]?.data || [];
//         // console.log(users)

//         for (const user of users) {
//             const { userId, name } = user;
//             const results = await query('SELECT * FROM attendance_users WHERE user_id = ?', [userId]);

//             if (results.length > 0) {
//                 if (results[0].employee_status === '1') {
//                     const [lastPunch] = await query('SELECT MAX(timestamp) as last_pounch FROM attendance_logs WHERE employee_id = ?', [userId]);
//                     const lastPunchDate = new Date(lastPunch.last_pounch);
//                     const daysDiff = (new Date() - lastPunchDate) / (1000 * 60 * 60 * 24);

//                     if (daysDiff >= 30) {
//                         const empId = results[0].emp_id;
//                         await query('UPDATE attendance_users SET employee_status = ? WHERE user_id = ?', ['0', userId]);
//                         await query('UPDATE user SET status = ? WHERE emp_id = ?', ['0', empId]);
//                         await query('UPDATE employees SET emp_status = ? WHERE emp_id = ?', ['0', empId]);
//                     }
//                 }
//             } else {
//                 await query(
//                     'INSERT INTO attendance_users (uid, role, name, user_id, employee_status) VALUES (?, ?, ?, ?, ?)',
//                     [user.uid, user.role, user.name, user.userId, '1']
//                 );
//             }
//         }

//         // Fetch logs
//         let logs = await zkInstance.getAttendances();
//         if (!Array.isArray(logs)) logs = [logs];
//         const logData = logs[0]?.data || [];

//         const [lastLogRow] = await query("SELECT timestamp FROM attendance_logs ORDER BY timestamp DESC LIMIT 1");
//         const lastLogDate = lastLogRow.length > 0 ? new Date(lastLogRow[0].timestamp) : new Date("2024-12-24");

//         for (const log of logs) {
//             const logDate = new Date(log.recordTime);
//             if (logDate > lastLogDate && logDate <= new Date()) {
//                 await query("INSERT INTO attendance_logs (employee_id, timestamp, status) VALUES (?, ?, ?)",
//                     [log.deviceUserId, log.recordTime, 0]);
//                 console.log(`✅ Log inserted: ${log.deviceUserId} at ${log.recordTime}`);
//             }
//         }

//         console.log("✅ Attendance Logs Stored in MySQL!");
//         await calculateEmployeeHours(); // Call attendance processor

//     } catch (err) {
//         console.error("❌ Error:", err);
//     } finally {
//         await zkInstance.disconnect();
//         db.end(err => {
//             if (err) console.error("❌ MySQL Disconnection Error:", err);
//             else console.log("✅ MySQL Disconnected.");
//         });
//     }
// })();

// async function calculateEmployeeHours() {
//     let connection;
//     try {
//         connection = await mysqlPromise.createConnection(dbConfig);
//         const [users] = await connection.execute('SELECT * FROM attendance_users');

//         for (const user of users) {
//             const { user_id, name, emp_id, employee_status, emp_attendance_type } = user;
//             if (employee_status !== '1' || !emp_id) continue;

//             const [employee] = await connection.execute('SELECT dept FROM employees WHERE emp_id = ?', [emp_id]);
//             const getElseDate = new Date('2024-12-24');

//             const [lastRecord] = await connection.execute('SELECT MAX(date) as last_date FROM attendance WHERE user_id = ?', [user_id]);
//             let startDate = lastRecord[0].last_date ? new Date(lastRecord[0].last_date) : getElseDate;
//             startDate.setDate(startDate.getDate() + 1);

//             let endDate = new Date();
//             endDate.setDate(endDate.getDate() - 1); // until yesterday

//             while (startDate <= endDate) {
//                 const formattedDate = startDate.toISOString().split('T')[0];
//                 const [logs] = await connection.execute(
//                     'SELECT timestamp FROM attendance_logs WHERE employee_id = ? AND DATE(timestamp) = ? ORDER BY timestamp',
//                     [user_id, formattedDate]
//                 );

//                 let totalHours = "00:00", workType = "Absent";

//                 if (logs.length % 2 === 1) {
//                     totalHours = "Error";
//                     workType = "Present";
//                 } else if (logs.length >= 2) {
//                     let totalWorkTime = 0;
//                     workType = "Present";

//                     if (emp_attendance_type == 1) {
//                         for (let i = 0; i < logs.length - 1; i += 2) {
//                             const inTime = new Date(logs[i].timestamp);
//                             const outTime = new Date(logs[i + 1].timestamp);
//                             totalWorkTime += (outTime - inTime) / (1000 * 60 * 60);
//                         }
//                     } else if (emp_attendance_type == 2) {
//                         const inTime = new Date(logs[0].timestamp);
//                         const outTime = new Date(logs[logs.length - 1].timestamp);
//                         let diffHours = (outTime - inTime) / (1000 * 60 * 60);

//                         if (diffHours < 2) totalWorkTime = diffHours;
//                         else if (diffHours < 5) totalWorkTime = diffHours - 0.167;
//                         else if (diffHours < 6.67) totalWorkTime = diffHours - 0.833;
//                         else totalWorkTime = diffHours - 1;
//                     }

//                     let h = Math.floor(totalWorkTime);
//                     let m = Math.round((totalWorkTime - h) * 60);
//                     totalHours = `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`;
//                 }

//                 const [exists] = await connection.execute('SELECT * FROM attendance WHERE user_id = ? AND date = ?', [user_id, formattedDate]);

//                 if (exists.length) {
//                     await connection.execute(
//                         'UPDATE attendance SET total_hours = ?, work_status = ? WHERE user_id = ? AND date = ?',
//                         [totalHours, workType, user_id, formattedDate]
//                     );
//                 } else {
//                     await connection.execute(
//                         'INSERT INTO attendance (user_id, date, total_hours, work_status) VALUES (?, ?, ?, ?)',
//                         [user_id, formattedDate, totalHours, workType]
//                     );
//                 }

//                 startDate.setDate(startDate.getDate() + 1);
//             }
//         }

//         console.log("✅ Attendance Hours Calculated for All Employees");
//     } catch (error) {
//         console.error("❌ Error Calculating Attendance:", error);
//     } finally {
//         if (connection) await connection.end();
//     }
// }


// // // const ZKLib = require("node-zklib");
// // // // import ZKLib from "node-zklib";
// // // // import mysql from "mysql2";
// // // // import util from "util"

// // // const mysql = require("mysql2");
// // // const util = require("util"); // Import utility module for promisifying MySQL queries

// // // // Connect to eSSL Biometric Device
// // // const zkInstance = new ZKLib("192.168.0.150", 4370, 10000, 4000);

// // // /**
// // //  * Credentials for connecting to the database
// // //  */
// // // const db = mysql.createConnection({
// // //     host: "localhost",
// // //     user: "root", // Change if needed
// // //     password: "root", // Your MySQL password
// // //     database: "gighz"
// // // });

// // // /**
// // //  * Promisify MySQL queries
// // //  */
// // // const query = util.promisify(db.query).bind(db);

// // // /**
// // //  * Connecting to the database
// // //  */
// // // db.connect(err => {
// // //     if (err) {
// // //         console.error("❌ MySQL Connection Failed:", err);
// // //         process.exit(1); // Exit if DB connection fails
// // //     }
// // //     console.log("✅ Connected to MySQL!");
// // // });

// // // (async () => {
// // //     try {
// // //         await zkInstance.createSocket(); // Connecting to biometric device
// // //         console.log("✅ Connected to eSSL Biometric Device!");

// // //         let users = await zkInstance.getUsers(); // Fetching users from biometric

// // //         if (!Array.isArray(users)) {
// // //             users = [users]; // Ensure users is an array
// // //         }

// // //         users.sort((b, a) => new Date(a.uid) - new Date(b.uid));
// // //         // console.log("✅ Users:", users);
// // //         users = users[0].data;

// // //         // Store users in the database (only new users)
// // //         for (const user of users) {
// // //             const { userId, name } = user;

// // //             const results = await query('SELECT * FROM attendance_users WHERE user_id = ?', [userId]);
// // //             // console.log(results)
// // //             if (results.length > 0) {
// // //                 // console.log(results.name);
// // //                 if (results.employee_status == '1') {
// // //                     const employeeLastPounch = await query('SELECT max(timestamp) as last_pounch FROM attendance_logs WHERE employee_id = ?', [userId]);
// // //                     let employeeLastPounchDate = employeeLastPounch[0].last_pounch;
// // //                     // console.log(employeeLastPounchDate);
// // //                     let today = new Date();
// // //                     let dayDiff = (today - employeeLastPounchDate) / (1000 * 60 * 60 * 24);

// // //                     if (dayDiff >= 30) {
// // //                         await query('UPDATE attendance_users SET employee_status = ? WHERE user_id = ? ', ['0', userId]);
// // //                         await query('UPDATE user SET status = ? WHERE emp_id = ? ', ['0', results.emp_id]);
// // //                         await query('UPDATE employees SET emp_status = ? WHERE emp_id = ? ', ['0', results.emp_id]);
// // //                     }
// // //                 }
// // //             }
// // //             else if (results.length == 0) {
// // //                 let insertQuery = "INSERT INTO attendance_users (uid, role, name, user_id, employee_status) VALUES (?, ?, ?, ?, ?)";
// // //                 await query(insertQuery, [user.uid, user.role, user.name, user.userId, '1']);
// // //                 // console.log(`✅ Inserted: ${user.userId}`);
// // //             }

// // //         }



// // //         // // Fetch all attendance logs
// // //         let logs = await zkInstance.getAttendances();

// // //         if (!Array.isArray(logs)) {
// // //             logs = [logs]; // Ensure logs is an array
// // //         }

// // //         if (!logs.length || !logs[0].data) {
// // //             console.warn("⚠️ No attendance data found.");
// // //         } else {
// // //             const logData = logs[0].data;
// // //             let yesterday = new Date();
// // //             // yesterday.setDate(yesterday.getDate() - 1); // Subtract 1 day

// // //             // const formattedDate = yesterday.toISOString().split('T')[0];
// // //             // Get the last recorded timestamp
// // //             const lastLogRow = await query("SELECT timestamp FROM attendance_logs ORDER BY timestamp DESC LIMIT 1");
// // //             const lastLog = lastLogRow.length > 0 ? new Date(lastLogRow[0].timestamp) : new Date('2024-12-24');
// // //             for (const log of logData) {
// // //                 const logDate = new Date(log.recordTime);
// // //                 if ((!lastLog || logDate > lastLog) && logDate <= yesterday) {
// // //                     // let sql = "INSERT INTO attendance_logs (employee_id, timestamp, status) VALUES (?, ?, ?)";
// // //                     // await query(sql, [log.deviceUserId, log.recordTime, 0]);
// // //                     console.log(`✅ Log inserted: ${log.deviceUserId} at ${log.recordTime}`);
// // //                 }
// // //             }
// // //         }

// // //         console.log("✅ Attendance Data Stored in MySQL!");
// // //         calculateEmployeeHours();
// // //     } catch (error) {
// // //         console.error("❌ Error:", error);
// // //     } finally {
// // //         await zkInstance.disconnect();
// // //         console.log("✅ Disconnected from Biometric Device.");

// // //         db.end(err => {
// // //             if (err) console.error("❌ MySQL Disconnection Error:", err);
// // //             else console.log("✅ MySQL Disconnected.");
// // //         });
// // //     }
// // // })();

// // // const ZKLib = require("node-zklib");
// // // const mysql = require('mysql2/promise');

// // // // Connect to eSSL Biometric Device
// // // const zkInstance = new ZKLib("192.168.0.150", 4370, 10000, 4000);
// // // // Database connection
// // // const dbConfig = {
// // //     host: 'localhost',
// // //     user: 'root',
// // //     password: 'root',
// // //     database: 'gighz'
// // // };

// // // async function calculateEmployeeHours() {
// // //     let connection;
// // //     try {
// // //          connection = await mysql.createConnection(dbConfig);
// // //         //  console.log('hello');
// // //          await zkInstance.createSocket(); // Connecting to biometric device
// // //         // console.log("✅ Connected to eSSL Biometric Device!");

// // //         // Fetch all employees
// // //         const [users] = await connection.execute('SELECT * FROM attendance_users');
// // //         // console.log('Attendance User Connected Success Fully');

// // //         for (const user of users) {
// // //             const { user_id, name, emp_id, employee_status, emp_attendance_type } = user;
// // //             let getElseDate = new Date('2024-12-24'); // if user not has last proccesed date it will start before 10 days
// // //             // console.log(employee_status)
// // //             if (employee_status == '1' && emp_id != null) {
// // //                 // console.log('IF Staart...')
// // //                 // fetch employee detail from employees table.
// // //                 const [employees] = await connection.execute('SELECT dept FROM employees WHERE emp_id = ?', [emp_id]);
// // //                 // console.log(employees[0].dept, emp_id);

// // //                 // Get last processed date from attendance table
// // //                 const [lastRecord] = await connection.execute(
// // //                     'SELECT MAX(date) as last_date FROM attendance WHERE user_id = ?',
// // //                     [user_id]
// // //                 );
// // //                 // console.log(lastRecord[0].last_date)
// // //                 let lastDate = lastRecord[0].last_date ? new Date(lastRecord[0].last_date) : null;
// // //                 let startDate = lastDate ? new Date(lastDate) : getElseDate;
// // //                 startDate = new Date(startDate.setDate(startDate.getDate() + 1)).toISOString().split('T')[0]; // Ensure it starts from the next day
// // //                 let yesterday = new Date();
// // //                 yesterday = new Date(yesterday.setDate(yesterday.getDate() - 1)).toISOString().split('T')[0]; // Process until yesterday


// // //                 // console.log(`start Date = ${startDate} : End Date = ${new Date(yesterday)}`)
// // //                 while (new Date(startDate) <= new Date(yesterday) || new Date(yesterday) == new Date(startDate)) {
// // //                     let formattedDate = startDate;//.toISOString().split('T')[0]
// // //                     // console.log("FORMATED DATE " + formattedDate);

// // //                     // console.log(`YESTERDAY : ${yesterday} -> FORMATED DATE : ${formattedDate} -> START dATE : ${startDate}`);
// // //                     // Fetch logs for this employee on this date
// // //                     const [logs] = await connection.execute(
// // //                         'SELECT timestamp FROM attendance_logs WHERE employee_id = ? and DATE(timestamp) = ? ORDER BY timestamp',
// // //                         [user_id, formattedDate]
// // //                     );
// // //                     let workType = 'Absent'
// // //                     let totalHours = "00:00";
// // //                     // console.log(logs);
// // //                     if (logs.length % 2 === 1) {
// // //                         // console.log(`Lenth Of Log is ${logs.length}`)
// // //                         totalHours = "Error";
// // //                         workType = 'Present'
// // //                     }
// // //                     else if (logs.length >= 1) {
// // //                         let totalWorkTime = 0;
// // //                         // console.log(`USER ID IS ${user_id}`)
// // //                         workType = 'Present'
// // //                         if (emp_attendance_type == 1) {

// // //                             for (let i = 0; i < logs.length - 1; i += 2) {

// // //                                 // console.log(`Normal Employee ${user_id} -> ${name}`);
// // //                                 let checkIn = new Date(logs[i].timestamp);
// // //                                 // let checkIn = new Date(logs[i].timestamp).toLocaleTimeString('en-GB', { hour12: false });

// // //                                 let checkOut = logs[i + 1] ? new Date(logs[i + 1].timestamp) : null;
// // //                                 // let checkOut =logs[i + 1] ? new Date(logs[i + 1].timestamp).toLocaleTimeString('en-GB', { hour12: false }): null;

// // //                                 if (!checkOut) break; // Prevents calculating work time if there's no check-out


// // //                                 totalWorkTime += (checkOut - checkIn) / (1000 * 60 * 60); // Convert ms to hours

// // //                                 // console.log(checkIn+' : '+checkOut+' = '+totalWorkTime);
// // //                                 // console.log(`CHECK IN = ${checkIn} CHECK OUT = ${checkOut} TOTAL  = ${totalWorkTime}`);
// // //                             }

// // //                         }
// // //                         else if (emp_attendance_type == 2) {
// // //                             // console.error(`Feild Technition ${user_id} -> ${name}`);
// // //                             let feildin = new Date(logs[0].timestamp);
// // //                             let feildOut = logs[logs.length - 1] ? new Date(logs[logs.length - 1].timestamp) : null;
// // //                             if (!feildOut) break;

// // //                             let diffHours = (feildOut - feildin) / (1000 * 60 * 60);

// // //                             // Apply deductions based on working hours
// // //                             if (diffHours < 2) {
// // //                                 totalWorkTime = diffHours.toFixed(2);
// // //                             } else if (diffHours < 5) {
// // //                                 totalWorkTime = (diffHours - 0.167).toFixed(2); // Deduct 10 minutes
// // //                             } else if (diffHours < 6.67) {
// // //                                 totalWorkTime = (diffHours - 0.833).toFixed(2); // Deduct 50 minutes
// // //                             } else {
// // //                                 totalWorkTime = (diffHours - 1).toFixed(2); // Deduct 1 hour
// // //                             }
// // //                         }

// // //                         let hours = Math.floor(totalWorkTime);
// // //                         let minutes = Math.round((totalWorkTime - hours) * 60);
// // //                         totalHours = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`; // Format as HH:MM
// // //                     }
// // //                     // console.log('Formated dates : '+ formattedDate);
// // //                     let [result] = await connection.execute('SELECT date, user_id FROM attendance WHERE user_id = ? and date = ?', [user_id, formattedDate]);
// // //                     if (result.length > 0) {
// // //                         // console.log(`${user_id} AND ${formattedDate} ARE DUPLLICATE ENTRY...`);
// // //                         await connection.execute('UPDATE attendance SET total_hours = ? where user_id = ? and date = ?', [totalHours, user_id, formattedDate]);
// // //                     }
// // //                     else {
// // //                         // Insert or update attendance record
// // //                         await connection.execute(
// // //                             'INSERT INTO attendance (user_id, date, total_hours, work_status) VALUES (?, ?, ?, ?)',
// // //                             [user_id, formattedDate, totalHours, workType]
// // //                         );
// // //                     }
// // //                     // console.log(`✅ Processed: ${name} (${user_id}) on ${formattedDate} - Hours: ${totalHours}`);

// // //                     // Move to the next day
// // //                     startDate = new Date(startDate)
// // //                     startDate = new Date(startDate.setDate(startDate.getDate() + 1)).toISOString().split('T')[0];
// // //                 }
// // //                 // console.log('IF END...')
// // //             }

// // //         }

// // //         console.log('✅ ALL DATA CALCULATED SUCCESSFULLY...')

// // //     } catch (error) {
// // //         console.log('❌ Error to Proccessing Data');
// // //         // console.error("❌ Error processing attendance:", error);
// // //     } finally {
// // //         try{
// // //             await zkInstance.disconnect();
// // //         }
// // //         catch{

// // //         }
// // //         if(connection)
// // //         {
// // //             try{

// // //                 await connection.end();
// // //             }
// // //             catch{

// // //             }
// // //         }
// // //     }

// // // }

// // // // Run the function
// // // calculateEmployeeHours();

const ZKLib = require("node-zklib");
const mysql = require("mysql2/promise");

const zkInstance = new ZKLib("192.168.0.150", 4370, 10000, 4000);

// Database Configuration
const dbConfig = {
    host: "localhost",
    user: "root",
    password: "root",
    database: "gighz"
};

(async () => {
    let connection;
    var flag = false;
    let deviceconnected = false;
    try {
        // MySQL Connection
        connection = await mysql.createConnection(dbConfig);
        console.log("✅ Connected to MySQL!");

        await calculateEmployeeHours(connection);
        return;

        // Biometric Device Connection
        await zkInstance.createSocket();
        deviceconnected = true;
        console.log("✅ Connected to eSSL Biometric Device!");

        // --- Fetch Users from Device ---
        let users = await zkInstance.getUsers();
        if (!Array.isArray(users)) users = [users];
        users = users[0]?.data || [];
        // console.log(users)

        for (const user of users) {
            const { uid, role, name, userId } = user;
            const [existing] = await connection.execute('SELECT * FROM attendance_users WHERE user_id = ?', [userId]);

            if (existing.length > 0) {
                const [logCheck] = await connection.execute('SELECT MAX(timestamp) as last_punch FROM attendance_logs WHERE employee_id = ?', [userId]);
                const lastPunch = logCheck[0]?.last_punch ? new Date(logCheck[0].last_punch) : null;
                const today = new Date();
                await connection.execute("UPDATE attendance_users au JOIN employees e ON e.name LIKE CONCAT(au.name, '%') SET au.emp_id = e.emp_id WHERE au.emp_id IS NULL OR au.user_id = ?", [userId])

                if (existing[0].employee_status == '1' && lastPunch) {
                    const dayDiff = (today - lastPunch) / (1000 * 60 * 60 * 24);
                    if (dayDiff >= 30) {
                        await connection.execute('UPDATE attendance_users SET employee_status = ? WHERE user_id = ?', ['0', userId]);
                        await connection.execute('UPDATE user SET status = ? WHERE emp_id = ?', ['0', existing[0].emp_id]);
                        await connection.execute('UPDATE employees SET emp_status = ? WHERE emp_id = ?', ['0', existing[0].emp_id]);
                    }
                }
            } else {
                await connection.execute(
                    "INSERT INTO attendance_users (uid, role, name, user_id, employee_status) VALUES (?, ?, ?, ?, ?)",
                    [uid, role, name, userId, '1']
                );
                console.log('new User...')
            }
        }

        // --- Fetch Attendance Logs ---
        let logs = await zkInstance.getAttendances();
        if (!Array.isArray(logs)) logs = [logs];
        const logData = logs[0]?.data || [];

        const [lastLogRow] = await connection.execute("SELECT timestamp FROM attendance_logs ORDER BY timestamp DESC LIMIT 1");
        const lastLog = lastLogRow.length > 0 ? new Date(lastLogRow[0].timestamp) : new Date('2024-12-24');
        const today = new Date();

        for (const log of logData) {
            const logDate = new Date(log.recordTime);
            if (logDate > lastLog && logDate <= today) {
                await connection.execute(

                    "INSERT INTO attendance_logs (employee_id, timestamp, status) VALUES (?, ?, ?)",
                    [log.deviceUserId, log.recordTime, 0]
                );
                flag = true;
                console.log(`✅ Log inserted: ${log.deviceUserId} at ${log.recordTime}`);
            }
        }

        console.log("✅ Attendance Data Stored in MySQL!");

        // --- Calculate Employee Hours ---
        if (flag) {
            console.log('colculation Start...');
        }
        await calculateEmployeeHours(connection);


    } catch (error) {
        console.error("❌ Error:", error);
    } finally {
        try { await zkInstance.disconnect(); } catch (e) { }
        if (connection) {
            try { await connection.end(); } catch (e) { }
        }
        console.log("✅ Disconnected from Biometric Device and MySQL.");
    }
})();

async function calculateEmployeeHours(connection) {
    try {
        const [users] = await connection.execute('SELECT * FROM attendance_users');
        const [holidays] = await connection.execute('SELECT holiday_date FROM company_holiday');

        let holiday = [];
        for (let row of holidays) {
            let dateObj = new Date(row.holiday_date);
            let date = `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')}`;
            holiday.push(date);
        }
        // console.log('new Holiday is : ' + holiday);

        const defaultStartDate = new Date('2024-12-24');

        for (const user of users) {
            const { user_id, name, emp_id, employee_status, emp_attendance_type } = user;
            if (employee_status == '1' && (emp_id != null || emp_attendance_type == 3 || emp_attendance_type == 4)) {

                // const [empData] = await connection.execute('SELECT doj FROM employees WHERE emp_id = ?', [emp_id]);
                // let doj = empData[0].doj ? new Date(empData[0].doj) : defaultStartDate;

                if (emp_id != 'GZ29') {
                    continue;
                }

                const [lastRecord] = await connection.execute('SELECT MAX(date) as last_date FROM attendance WHERE user_id = ?', [user_id]);
                let startDate = lastRecord[0].last_date ? new Date(lastRecord[0].last_date) : defaultStartDate;
                startDate = new Date(startDate.setDate(startDate.getDate() + 1)).toISOString().split('T')[0];

                let endDate = new Date();

                endDate = new Date(endDate.setDate(endDate.getDate() - 1)).toISOString().split('T')[0];

                // const leaverequests = getThisOELeaves(connection, emp_id, startDate, endDate)
                // console.log(`Start Date : ${startDate} \n End Date : ${endDate}`)

                while (startDate <= endDate) {
                    // console.log('hai')
                    const dateStr = startDate;
                    const [logs] = await connection.execute(
                        'SELECT timestamp FROM attendance_logs WHERE employee_id = ? AND DATE(timestamp) = ? ORDER BY time(timestamp)',
                        [user_id, dateStr]
                    );

                    let totalHours = "00:00";
                    let workType = 'Absent';

                    let worked = emp_attendance_type == 2 ? 'Feildtech' : (emp_attendance_type == 3 ? 'General' :
                        (emp_attendance_type == 4 ? 'Watchman' : 'Normal')
                    );

                    if (logs.length % 2 === 1) {


                        totalHours = "Error";
                        workType = 'Present';
                    } else if (logs.length > 0) {
                        let totalWorkTime = 0;
                        workType = 'Present';

                        if (emp_attendance_type == 1) {
                            for (let i = 0; i < logs.length - 1; i += 2) {
                                let inTime = new Date(logs[i].timestamp);
                                let outTime = new Date(logs[i + 1].timestamp);
                                totalWorkTime += (outTime - inTime) / (1000 * 60 * 60);
                            }
                            worked = 'Normal';
                            if (totalWorkTime < 5) {
                                workType = 'Offday';
                            } else if (totalWorkTime < 7) {
                                workType = 'Permission';
                            } else {
                                workType = 'Present';
                            }

                        } else if (emp_attendance_type == 2) {
                            let inTime = new Date(logs[0].timestamp);
                            let outTime = new Date(logs[logs.length - 1].timestamp);
                            let hours = (outTime - inTime) / (1000 * 60 * 60);

                            if (hours < 2) totalWorkTime = hours;
                            else if (hours < 5) totalWorkTime = hours - 0.167;
                            else if (hours < 6.67) totalWorkTime = hours - 0.833;
                            else totalWorkTime = hours - 1;

                            worked = 'Feildtech';
                        }
                        else if (emp_attendance_type == 3 || emp_attendance_type == 4) {
                            let inTime = new Date(logs[0].timestamp);
                            let outTime = new Date(logs[logs.length - 1].timestamp);
                            let hours = (outTime - inTime) / (1000 * 60 * 60);
                            totalWorkTime = hours;
                            worked = emp_attendance_type == 3 ? 'General' : 'Watchman';
                        }

                        let h = Math.floor(totalWorkTime);
                        let m = Math.round((totalWorkTime - h) * 60);
                        totalHours = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
                    }

                    if (workType === 'Absent' && emp_attendance_type != 4 && emp_attendance_type != 3) {
                        let issunday = new Date(dateStr);
                        if (issunday.getDay() === 0 || holiday.includes(dateStr)) {
                            // console.log(dateStr + ' is a Holiday');
                            workType = 'Absent';
                        }
                        else {
                            let lop = false;
                            let [leavebals] = await connection.execute('select remaining_leaves from employees where emp_id = ?', [emp_id])
                            let leavebalence = leavebals[0].remaining_leaves;
                            let newLeaveBalence = 0;

                            let [leaveRequests] = await connection.execute("select * from leave_request where start_date <= ? and end_date >= ? and emp_id = ?", [dateStr, dateStr, emp_id]);
                            let leave_id = leaveRequests[0].id;
                            let leave_status = leaveRequests[0].status;
                            let leave_act_count = leaveRequests[0].leave_actual;


                            // console.log('⭕ actual permission count ' + leave_act_count);

                            if (leave_status == 'approved') {
                                workType = 'APL';
                                if (leavebals.length > 0) {
                                    if (leavebalence != 0 && leavebalence > 0) {
                                        newLeaveBalence = leavebalence - 1;
                                    }
                                    else if (leavebalence == 0 || leavebalence < 0) {
                                        // Step 1: Check if a record exists
                                        lop = true;
                                        newLeaveBalence = 0;
                                    }

                                }
                            }
                            else if (leave_status == 'rejected') {
                                workType = 'RL';
                                lop = true;

                                if (leavebals.length > 0) {

                                    if (leavebalence != 0 && leavebalence > 0) {
                                        newLeaveBalence = leavebalence - 1;
                                    }
                                    else if (leavebalence == 0 || leavebalence < 0) {
                                        // Step 1: Check if a record exists
                                        newLeaveBalence = 0;
                                    }

                                }
                                if (leave_act_count >= 1) {
                                    let count = leave_act_count - 1;
                                    await connection.execute("UPDATE leave_request SET leave_actual = ? WHERE id = ?", [count, leave_id]);
                                    lop = false;
                                }



                            }
                            else {
                                workType = 'NA';
                                if (leavebals.length > 0) {

                                    if (leavebalence != 0 && leavebalence > 0) {
                                        newLeaveBalence = leavebalence - 1;
                                    }
                                    else if (leavebalence == 0 || leavebalence < 0) {
                                        // Step 1: Check if a record exists
                                        lop = true;
                                        newLeaveBalence = 0;
                                    }
                                }

                            }

                            await connection.execute('Update employees set remaining_leaves = ? where emp_id = ? ', [newLeaveBalence, emp_id]);

                            if (lop) {
                                lop = false;
                                const [rows] = await connection.execute(
                                    'SELECT * FROM tbl_lop WHERE lop_user = ? AND lop_date = ?',
                                    [emp_id, dateStr]
                                );

                                if (rows.length > 0) {
                                    // Record exists → update
                                    await connection.execute(
                                        'UPDATE tbl_lop SET lop_total = ? WHERE lop_user = ? AND lop_date = ?',
                                        [1, emp_id, dateStr]
                                    );
                                } else {
                                    // Record doesn't exist → insert
                                    await connection.execute(
                                        'INSERT INTO tbl_lop (lop_user, lop_date, lop_total) VALUES (?, ?, ?)',
                                        [emp_id, dateStr, 1]
                                    );
                                }
                            }

                        }
                    }

                    const [existing] = await connection.execute('SELECT * FROM attendance WHERE user_id = ? AND date = ?', [user_id, dateStr]);
                    if (existing.length > 0) {
                        // await connection.execute('UPDATE attendance SET total_hours = ?, work_status = ?, work_type = ? WHERE user_id = ? AND date = ?', [totalHours, workType, worked, user_id, dateStr]);
                    } else {
                        // await connection.execute('INSERT INTO attendance (user_id, date, total_hours, work_status, work_type) VALUES (?, ?, ?, ?, ?)', [user_id, dateStr, totalHours, workType, worked]);
                        console.log(`✅ Processed: ${name} (${user_id}) - ${dateStr} on ${totalHours} - Hours: ${workType}`);
                    }

                    startDate = new Date(startDate)
                    startDate = new Date(startDate.setDate(startDate.getDate() + 1)).toISOString().split('T')[0];
                }
            }
        }

        // console.log("✅ Employee Hours Calculated Successfully!");
    } catch (error) {
        console.error("❌ Error calculating hours:", error);
    }
}

// async function getThisOELeaves(connection, empID, startDate, endDate) {
//     const [rows] = await connection.execute(
//         `SELECT start_date, end_date, reason, total_num_leaves, emp_id, status
//          FROM leave_request
//          WHERE start_date >= ? AND end_date <= ? AND emp_id = ?`,
//         [startDate, endDate, empID]
//     );

//     const leaveRequests = {
//         approved: [],
//         rejected: [],
//         pending: []
//     };

//     for (const row of rows) {
//         const status = row.status.toLowerCase();
//         let current = new Date(row.start_date);
//         const end = new Date(row.end_date);

//         while (current <= end) {
//             // const dateStr = current.toISOString().split('T')[0];
//             const dateStr = `${current.getFullYear()}-${String(current.getMonth() + 1).padStart(2, '0')}-${String(current.getDate()).padStart(2, '0')}`;


//             if (status === 'approved') {
//                 leaveRequests.approved.push(dateStr);
//             } else if (status === 'rejected') {
//                 leaveRequests.rejected.push(dateStr);
//             } else if (status === 'pending') {
//                 leaveRequests.pending.push(dateStr);
//             }

//             current.setDate(current.getDate() + 1); // increment by 1 day
//         }
//     }

//     return leaveRequests;
// }
