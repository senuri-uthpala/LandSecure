# LandSecure — Gem Mining Objection & Complaint Management System
(පෙර නම GemGuard) · PHP 8 + MySQL. Composer / Laravel / internet අවශ්‍ය නැත.

## Install (WAMP)
1. `landsecure` folder එක `C:\wamp64\www\` තුළට copy කරන්න.
2. phpMyAdmin → **Import** → `database/landsecure.sql` (database `landsecure_db` auto හැදේ).
3. MySQL password / port වෙනස් නම් `config/config.php` වෙනස් කරන්න. `APP_KEY` එකට දිග random text එකක් දාන්න (**දත්ත ඇතුළත් කිරීමට පෙර පමණි**).
4. `http://localhost/landsecure/check.php` විවෘත කර සියල්ල OK දැයි බලන්න. පසුව `check.php` delete කරන්න.
5. Public: `http://localhost/landsecure/`  ·  Regional: `http://localhost/landsecure/regional/login.php`

## Demo logins (password: `LandSecure@2026` — පළමු login පසු වෙනස් කරන්න)
colombo · ratnapura · eheliyagoda · naula · monaragala · matara  (Regional Branch එකත් තෝරන්න: එම නමේ Regional Office)
Districts → branch බෙදීම පෙර පරිදිම (`districts.branch_id`).

## GemGuard v2 → LandSecure වෙනස්කම්
- **නම**: GemGuard → LandSecure (හැම තැනම). Database නම `landsecure_db`.
- **Login**: public user ට ඕනෑම දිනක log වීමට පුළුවන් (දින 14 login limit නැත). `ACCESS_DAYS` වෙනුවට `config.php` හි `OBJECTION_DAYS` (14).
- **Objection expiry**: එක් විරෝධතාවක් ඉදිරිපත් කළ දින සිට දින 14ක් පමණක් site එකේ පෙනේ (public "මගේ ඉදිරිපත් කිරීම්", regional dashboard / lists, track). ඊට පසු **මකා නොදමා** database එකේ තබයි; Regional → **Expired Objections** පිටුවේ බලන්න, Reports වලින් export කරන්න. Expired objection එකක status වෙනස් කළ නොහැක (read only).
  - public user ගේ "මගේ ඉදිරිපත් කිරීම්" හි කල් ඉකුත් ගණන පමණක් සටහනක් ලෙස පෙන්වයි.
  - Division page එකේ countdown = ඔහුගේ ඉක්මනින්ම අවසන් වන විරෝධතාව.
  - එකම ඉඩමකට එකම NIC එකෙන් දෙවරක් විරෝධතා දැමිය නොහැක (පෙර නීතියමයි; කල් ඉකුත් වූවත් එසේමයි).
- **භාෂා 3**: සිංහල / தமிழ் / English (header switch). සියලු public සහ regional පිටු. DS division නම් Sinhala + English පවතී; Tamil නම් `ds_divisions.name_ta` හි දැමූ විට පෙනේ (හිස් නම් English). Districts 25 ට Tamil නම් ඇත.
- **Columns**: `col1`, `col2` ඉවත් කරන ලදී; `villege→village`, `longtiude→longitude`, `latutude→latitude`. Columns: `district, ds_div, gs_dv, village, land_name, address, longitude, latitude, regional_branch`. පරණ spelling සහිත Excel files තවමත් upload / import වේ (col1/col2 නොසලකා හරියි).
- අනිත් සියල්ල (public view, regional views, Regional Offices 6, DS Divisions 340, demo records, track.php, NIC/phone encryption) **වෙනස් නැත**.

## පරණ GemGuard database එකෙන් යාම
`database/landsecure.sql` import කරන්න (නව database `landsecure_db`). පරණ data ඕන නම් phpMyAdmin Export/Import කරන්න.

## සැබෑ භාවිතයට පෙර (කලින් පරිදිමයි)
1. Demo land records ("[Demo] …") delete: `DELETE FROM land_records WHERE land_name LIKE '[Demo]%';`
2. District → branch බෙදීම උපකල්පනයක් — `districts.branch_id` වෙනස් කරන්න.
3. DS Divisions 340 නිල ලැයිස්තුව සමඟ පරීක්ෂා කරන්න.
4. NIC + phone සැබෑ identity verification නොවේ (SMS OTP එකතු කරන්න).
5. HTTPS සහ database backup භාවිතා කරන්න.
