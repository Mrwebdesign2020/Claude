import json, itertools
c = itertools.count(1)
def req(r, msg="This field is required"):
    return {"required": {"value": r, "message": msg}}
def base(el, name, label, tpl, extra_attr=None, rules=None, placeholder=""):
    a = {"type": "text", "name": name, "value": "", "class": "", "placeholder": placeholder}
    a.update(extra_attr or {})
    return {"index": next(c), "element": el, "attributes": a,
            "settings": {"container_class": "", "label": label, "admin_field_label": label,
                         "label_placement": "", "help_message": "",
                         "validation_rules": rules or req(False), "conditional_logics": []},
            "editor_options": {"title": label, "template": tpl},
            "uniqElKey": f"el_{name}"}
def text(n, l, r=True, ph=""): return base("input_text", n, l, "inputText", rules=req(r), placeholder=ph)
def email(n, l): return base("input_email", n, l, "inputText", {"type": "email"},
    {"required": {"value": True, "message": "Enter your email"}, "email": {"value": True, "message": "Enter a valid email address"}})
def url(n, l): return base("input_url", n, l, "inputText", {"type": "url"},
    {"required": {"value": False, "message": ""}, "url": {"value": True, "message": "Enter a full URL, starting with https://"}})
def area(n, l, r): 
    f = base("textarea", n, l, "inputTextarea", {"rows": 4, "cols": 2}, req(r)); f["attributes"].pop("type"); return f
def select(n, l, opts):
    f = base("select", n, l, "select", {"type": None}, req(True))
    f["attributes"].pop("type")
    f["settings"]["advanced_options"] = [{"label": lab, "value": v, "calc_value": ""} for v, lab in opts]
    f["settings"]["enable_select_2"] = "no"
    f["settings"]["placeholder"] = ""
    f["editor_options"]["element"] = "select"
    return f
def check(n, l, label):
    f = base("input_checkbox", n, l, "inputCheckable", {"type": "checkbox"}, req(True, "Please agree to the terms"))
    f["settings"]["advanced_options"] = [{"label": label, "value": "yes", "calc_value": ""}]
    return f
def button(t):
    return {"uniqElKey": "el_submit", "element": "button", "attributes": {"type": "submit", "class": ""},
            "settings": {"align": "left", "button_style": "default", "container_class": "", "help_message": "",
                         "background_color": "#0e1512", "button_size": "md", "color": "#ffffff",
                         "button_ui": {"type": "default", "text": t, "img_url": ""}},
            "editor_options": {"title": "Submit Button"}}
contact = {"fields": [
    text("name", "Your name"), text("agency", "Agency", False), email("email", "Email"),
    select("topic", "Topic", [("planning", "A relaunch I am planning"), ("support", "Help with a scan or a report"),
        ("pilot", "The pilot programme"), ("security", "Security and data"), ("other", "Something else")]),
    url("store", "Store URL (optional)"), area("message", "Message", True)], "submitButton": button("Send message")}
c = itertools.count(1)
W = ["January – March", "April – June", "July – September", "Later this year"]
S = ["Up to 10,000 records", "Up to 50,000 records", "Up to 250,000 records", "More than 250,000 records"]
pilot = {"fields": [
    text("name", "Your name"), text("agency", "Agency"), email("email", "Email"), text("website", "Website"),
    select("when", "Next relaunch", [(x, x) for x in W]), select("size", "Store size, roughly", [(x, x) for x in S]),
    area("about", "About the store", False), check("agree", "Terms", "I agree to the terms and the privacy policy")],
    "submitButton": button("Apply for the pilot")}
for k, v in (("contact", contact), ("pilot", pilot)):
    json.dump(v, open(f"{k}.json", "w"), ensure_ascii=False)
    print(k, len(json.dumps(v, ensure_ascii=False)))
