-- Export daftar objek & dimensi (cm) dari 3ds Max ke CSV untuk RAB Teknik All-in-One
-- Cara pakai di 3ds Max: Scripting -> Run Script -> pilih file ini
(
    local outPath = getSaveFileName caption:"Simpan CSV untuk RAB Teknik All-in-One" types:"CSV (*.csv)|*.csv"
    if outPath != undefined do (
        local f = createFile outPath
        format "Name,Layer,Qty,LenX_cm,LenY_cm,LenZ_cm,Material\n" to:f
        local objs = if selection.count > 0 then selection as array else objects as array
        for o in objs where isKindOf o GeometryClass do (
            local bb = nodeLocalBoundingBox o
            local sx = abs (bb[2].x - bb[1].x)
            local sy = abs (bb[2].y - bb[1].y)
            local sz = abs (bb[2].z - bb[1].z)
            local lyr = if o.layer != undefined then o.layer.name else ""
            local mat = if o.material != undefined then o.material.name else ""
            local nm = substituteString o.name "," " "
            lyr = substituteString lyr "," " "
            mat = substituteString mat "," " "
            format "%,%,1,%,%,%,%\n" nm lyr (formattedPrint sx format:".1f") (formattedPrint sy format:".1f") (formattedPrint sz format:".1f") mat to:f
        )
        close f
        messageBox ("Selesai export CSV ke:\n" + outPath + "\n\nSilakan upload file ini di tab Estimator AI -> Data 3D (.csv).") title:"Export RAB 3ds Max"
    )
)
