<?php
declare(strict_types=1);
function profile_allowed(string $role,int $actor,int $target):bool {
    return can_manage_people($role)||($role==='employee'&&$actor===$target);
}
function profile_load(int $cid,int $actor,int $target):array {
    $m=current_membership($actor,$cid);
    if(!$m||!profile_allowed($m['role'],$actor,$target))throw new DomainException('Ficha no disponible.');
    $p=query('SELECT e.user_id,e.employee_code,e.department,e.workplace_id,u.name,u.email,u.active AS user_active,m.active AS membership_active,w.name AS workplace FROM employees e JOIN users u ON u.id=e.user_id JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id LEFT JOIN workplaces w ON w.company_id=e.company_id AND w.id=e.workplace_id WHERE e.company_id=? AND e.user_id=?',[$cid,$target])->fetch();
    if(!$p)throw new DomainException('Ficha no disponible.');
    return $p;
}
function profile_tab(string $tab):string {
    return in_array($tab,['general','jornada','horarios','ausencias','bolsa','documentos','proyectos'],true)?$tab:'general';
}
function profile_initials(string $name):string {
    $parts=preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY);
    return mb_strtoupper(implode('',array_map(fn($p)=>mb_substr($p,0,1),array_slice($parts,0,2))));
}
function profile_notifications(int $cid,int $uid,string $role):array {
    if(can_manage_people($role)){
        $spec=[
            ['Incidencias de fichaje','Solicitudes de rectificación pendientes','incidencias-list',"SELECT COUNT(*) FROM clock_corrections WHERE company_id=? AND status='pending'",[$cid]],
            ['Vacaciones y permisos','Solicitudes de ausencia pendientes','ausencias-solicitudes',"SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND status='pending'",[$cid]],
            ['Imputaciones de proyectos','Horas pendientes de autorización','imputaciones',"SELECT COUNT(*) FROM project_time WHERE company_id=? AND status='pending'",[$cid]],
            ['Documentos','Acuses de recibo pendientes','documentos',"SELECT COUNT(*) FROM employee_documents d LEFT JOIN document_receipts r ON r.company_id=d.company_id AND r.user_id=d.user_id AND r.document_id=d.id WHERE d.company_id=? AND d.receipt_required=1 AND r.document_id IS NULL",[$cid]]
        ];
    }elseif($role==='employee'){
        $spec=[
            ['Mis incidencias','Rectificaciones en tramitación','incidencias-list',"SELECT COUNT(*) FROM clock_corrections WHERE company_id=? AND user_id=? AND status='pending'",[$cid,$uid]],
            ['Mis ausencias','Solicitudes en tramitación','ausencias-solicitudes',"SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND user_id=? AND status='pending'",[$cid,$uid]],
            ['Mis documentos','Documentos pendientes de confirmar','documentos',"SELECT COUNT(*) FROM employee_documents d LEFT JOIN document_receipts r ON r.company_id=d.company_id AND r.user_id=d.user_id AND r.document_id=d.id WHERE d.company_id=? AND d.user_id=? AND d.receipt_required=1 AND r.document_id IS NULL",[$cid,$uid]],
            ['Mis comunicaciones','Avisos sin confirmar lectura','comunicaciones',"SELECT COUNT(*) FROM portal_messages p LEFT JOIN portal_message_reads r ON r.company_id=p.company_id AND r.message_id=p.id AND r.user_id=? WHERE p.company_id=? AND (p.recipient_id IS NULL OR p.recipient_id=?) AND r.message_id IS NULL",[$uid,$cid,$uid]]
        ];
    }else return [];
    return array_map(fn($s)=>['title'=>$s[0],'description'=>$s[1],'target'=>$s[2],'count'=>(int)query($s[3],$s[4])->fetchColumn()],$spec);
}
