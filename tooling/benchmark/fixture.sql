\set ON_ERROR_STOP on
begin;
do $$
begin
    if current_database() <> 'questions_test' or exists (select 1 from attempts)
        or (select count(*) from questions) <> 67
        or not exists (select 1 from users where email = 'estudante@estudo.example.test') then
        raise exception 'Prepare um PostgreSQL descartável com o StudyLaboratorySeeder antes da carga.';
    end if;
end
$$;
create temporary table load_questions as
    select n, nextval('questions_id_seq') id from generate_series(1, 9940) n;
insert into questions(id, public_id, created_at, updated_at, learning_generation, content_state_version)
    select id, gen_random_uuid(), now(), now(), 1, 1 from load_questions;
insert into question_revisions(question_id, revision_no, author_id, author_identity, learning_objective_id, taxonomy_snapshot, stem_md,
    explanation_md, difficulty, reference_title, reference_locator, license_code, rights_evidence, attribution,
    content_hash, created_at, updated_at)
    select q.id, 1, r.author_id, r.author_identity, r.learning_objective_id, r.taxonomy_snapshot,
        'Amostra sintética de carga '||q.n||'. Qual número é divisível por quatro?', 'Quatro é divisível por quatro.', 'easy',
        'Teste de carga', 'Amostra '||q.n, 'CC0-1.0', 'Fixture de teste do projeto', 'Laboratório', r.content_hash, now(), now()
    from load_questions q cross join lateral (select * from question_revisions order by id limit 1) r;
insert into options(revision_id, public_id, position, text_md, explanation_md, is_correct)
    select r.id, gen_random_uuid(), opt, opt::text, 'Amostra de explicação', opt=4
    from question_revisions r join load_questions q on q.id=r.question_id cross join generate_series(2,4) opt;
update question_revisions r set status='published', published_at=now(), learning_generation=1 from load_questions q where q.id=r.question_id;
insert into revision_prompts(revision_id, prompt)
    select r.id, r.stem_md from question_revisions r join load_questions q on q.id=r.question_id;
update questions q set current_revision_id=r.id from load_questions l join question_revisions r on r.question_id=l.id where q.id=l.id;
insert into users(name,email,password,email_verified_at,role,locale,timezone,created_at,updated_at)
    select 'Conta fictícia '||n, 'carga-'||n||'@estudo.example.test', u.password, now(), 'student', 'pt-BR', 'America/Sao_Paulo', now(), now()
    from generate_series(1,20) n cross join lateral (select password from users where email='admin@editorial.example.test') u;
create temporary table load_sessions as
    select nextval('study_sessions_id_seq') id, u.id user_id, s n
    from users u cross join generate_series(1,100) s where u.email like 'carga-%@estudo.example.test';
insert into study_sessions(id, public_id, user_id, mode, status, cursor, item_count, filters, started_at, finalized_at)
    select id, gen_random_uuid(), user_id, 'practice', 'finalized', 50, 50, '{}'::jsonb,
    now() - n * interval '1 hour', now() - n * interval '1 hour' + interval '20 minutes' from load_sessions;
insert into session_items(session_id, position, question_id, revision_id, state)
    select s.id, i, q.id, q.current_revision_id, 'answered'
    from load_sessions s cross join generate_series(1,50) i
    join load_questions l on l.n = 1 + mod((s.n-1)*50+i-1+s.user_id*113,9940)
    join questions q on q.id=l.id;
insert into attempts(public_id, session_item_id, question_id, revision_id, option_id, kind, outcome, learning_generation,
    current_generation_at_accept, effective_at)
    select gen_random_uuid(), items.id, items.question_id, items.revision_id, options.id, 'selected',
      case when options.is_correct then 'correct' else 'incorrect' end, 1, 1, s.started_at + items.position * interval '30 seconds'
    from session_items items join load_sessions fixture on fixture.id=items.session_id
    join study_sessions s on s.id=fixture.id join options on options.revision_id=items.revision_id and options.position=2+mod(items.position,3);
commit;
analyze;
select count(*) as questions from questions;
select count(*) as attempts from attempts;
